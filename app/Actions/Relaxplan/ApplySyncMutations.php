<?php

declare(strict_types=1);

namespace App\Actions\Relaxplan;

use App\Enums\RelaxplanEntity;
use App\Models\User;
use App\Support\Relaxplan\SyncTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * API-P002: menerapkan antrean mutasi Relaxplan milik satu pengguna, satu transaksi per mutasi.
 *
 * - Idempoten: `(user_id, mutation_id)` dicatat di `relaxplan_mutations`; pengiriman ulang dijawab `duplicate`.
 * - Penulis terakhir menang per baris. `updated_at` selalu diisi server (ADR-P03) dan dijamin naik tegas di
 *   dalam satu permintaan; `client_updated_at` hanya informasi.
 * - Mutasi yang gagal validasi atau aturan bisnis dijawab `rejected` dan tidak mengubah apa pun, termasuk
 *   catatan idempotensinya. Mutasi lain dalam permintaan yang sama tetap diproses.
 * - Semua kueri dibatasi `user_id` pemilik token (RULE-033). Isi tugas tidak masuk log (RULE-040).
 *
 * @phpstan-type Mutation array{mutation_id: string, entity: string, op: string, id: string, data?: array<string, mixed>|null}
 */
final class ApplySyncMutations
{
    private ?CarbonImmutable $lastTick = null;

    /**
     * @param  list<array<string, mixed>>  $mutations
     * @return list<array<string, mixed>>
     */
    public function handle(User $user, array $mutations): array
    {
        $results = [];

        foreach ($mutations as $mutation) {
            $results[] = $this->applyOne($user, $mutation);
        }

        return $results;
    }

    /**
     * @param  array<string, mixed>  $mutation
     * @return array<string, mixed>
     */
    private function applyOne(User $user, array $mutation): array
    {
        $entity = RelaxplanEntity::from((string) $mutation['entity']);
        $mutationId = Str::lower((string) $mutation['mutation_id']);
        $id = $entity->isSettings() ? (string) $mutation['id'] : Str::lower((string) $mutation['id']);
        $data = is_array($mutation['data'] ?? null) ? $mutation['data'] : [];

        try {
            $outcome = DB::transaction(
                fn (): array => $this->run($user, $entity, $mutationId, (string) $mutation['op'], $id, $data),
            );
        } catch (ValidationException $e) {
            $first = collect($e->errors())->flatten()->first();

            return $this->result($mutationId, 'rejected', $entity, $id, null, [
                'code' => 'validation_failed',
                'message' => is_string($first) && $first !== '' ? $first : 'Perubahan ini tidak bisa diterima.',
                'errors' => $e->errors(),
            ]);
        } catch (QueryException $e) {
            // Pesan QueryException memuat nilai kolom (judul, catatan), jadi tidak boleh sampai ke log (RULE-040).
            Log::error('relaxplan.sync.write_failed', ['entity' => $entity->value, 'sqlstate' => (string) $e->getCode()]);

            throw new \RuntimeException('Sinkron gagal.');
        }

        return $this->result($mutationId, $outcome['status'], $entity, $id, $outcome['updated_at'], null);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status: string, updated_at: string|null}
     */
    private function run(User $user, RelaxplanEntity $entity, string $mutationId, string $op, string $id, array $data): array
    {
        if ($entity->isReadOnly()) {
            throw ValidationException::withMessages(['entity' => ['Lampiran berkas dikirim lewat unggahan, bukan sinkron.']]);
        }

        $this->assertId($entity, $id);

        // Gerbang idempotensi: baris catatan dibuat lebih dulu. Dua permintaan dengan mutation_id sama saling
        // menunggu kunci baris ini, yang kedua mendapat 0 baris dan dijawab `duplicate`. Bila langkah di bawah
        // melempar galat, transaksi dibatalkan dan catatan ini ikut hilang.
        $recorded = DB::table('relaxplan_mutations')->insertOrIgnore([
            'user_id' => $user->getKey(),
            'mutation_id' => $mutationId,
            'entity' => $entity->value,
            'applied_at' => SyncTime::toDb($this->tick()),
        ]);

        if ($recorded === 0) {
            return ['status' => 'duplicate', 'updated_at' => $this->currentUpdatedAt($user, $entity, $id)];
        }

        $now = $this->tick();

        $updatedAt = $op === 'delete'
            ? $this->delete($user, $entity, $id, $now)
            : $this->upsert($user, $entity, $id, $data, $now);

        return ['status' => 'applied', 'updated_at' => $updatedAt];
    }

    private function assertId(RelaxplanEntity $entity, string $id): void
    {
        if ($entity->isSettings()) {
            if ($id !== RelaxplanEntity::SETTINGS_ID) {
                throw ValidationException::withMessages(['id' => ['ID pengaturan harus "'.RelaxplanEntity::SETTINGS_ID.'".']]);
            }

            return;
        }

        if (! Str::isUuid($id)) {
            throw ValidationException::withMessages(['id' => ['ID tidak valid.']]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function upsert(User $user, RelaxplanEntity $entity, string $id, array $data, CarbonImmutable $now): string
    {
        /** @var array<string, mixed> $validated */
        $validated = Validator::make($data, $entity->rules($data), RelaxplanEntity::messages())->validate();
        unset($validated['client_updated_at']);

        $existing = $this->find($user, $entity, $id);

        foreach (array_keys($entity->references()) as $column) {
            if (isset($validated[$column])) {
                $validated[$column] = Str::lower((string) $validated[$column]);
            }
        }

        $this->assertReferencesExist($user, $entity, $validated);

        $validated = match ($entity) {
            RelaxplanEntity::Category => $this->applyCategoryRules($existing, $validated),
            RelaxplanEntity::Task => $this->applyTaskRules($existing, $validated, $now),
            RelaxplanEntity::Subtask => $this->applySubtaskRules($user, $id, $validated),
            RelaxplanEntity::Link => $this->applyLinkRules($user, $id, $validated),
            default => $validated,
        };

        $attributes = $this->toStorage($entity, $validated);
        $stamp = SyncTime::toDb($now);
        $userId = $user->getKey();
        $table = $entity->table();

        if ($entity->isSettings()) {
            if ($existing !== null) {
                DB::table($table)->where('user_id', $userId)->update($attributes + ['updated_at' => $stamp]);
            } else {
                DB::table($table)->insert($attributes + ['user_id' => $userId, 'created_at' => $stamp, 'updated_at' => $stamp]);
            }
        } elseif ($existing !== null) {
            // Upsert pada tombstone menghidupkan barisnya lagi (penulis terakhir menang).
            DB::table($table)->where('user_id', $userId)->where('id', $id)
                ->update($attributes + ['updated_at' => $stamp, 'deleted_at' => null]);
        } else {
            DB::table($table)->insert($attributes + [
                'id' => $id,
                'user_id' => $userId,
                'created_at' => $stamp,
                'updated_at' => $stamp,
                'deleted_at' => null,
            ]);
        }

        return SyncTime::toIso($now);
    }

    private function delete(User $user, RelaxplanEntity $entity, string $id, CarbonImmutable $now): string
    {
        if ($entity->isSettings()) {
            throw ValidationException::withMessages(['id' => ['Pengaturan tidak bisa dihapus.']]);
        }

        $existing = $this->find($user, $entity, $id);

        // Menghapus yang tidak ada atau sudah terhapus dianggap berhasil (idempoten); tidak ada yang ditulis.
        if ($existing === null) {
            return SyncTime::toIso($now);
        }

        if ($existing->deleted_at !== null) {
            return SyncTime::toIso(SyncTime::fromDb((string) $existing->updated_at));
        }

        if ($entity === RelaxplanEntity::Category && (bool) $existing->is_default) {
            throw ValidationException::withMessages(['id' => ['Kategori bawaan tidak bisa dihapus.']]);
        }

        $stamp = SyncTime::toDb($now);
        $userId = $user->getKey();

        DB::table($entity->table())->where('user_id', $userId)->where('id', $id)
            ->update(['deleted_at' => $stamp, 'updated_at' => $stamp]);

        // Anak ikut berubah agar perangkat lain menerimanya lewat pull.
        if ($entity === RelaxplanEntity::Task) {
            DB::table('relaxplan_subtasks')->where('user_id', $userId)->where('task_id', $id)->whereNull('deleted_at')
                ->update(['deleted_at' => $stamp, 'updated_at' => $stamp]);
        }

        // Tautan dan lampiran berkas ikut dihapus bersama pemiliknya (tugas atau catatan), supaya perangkat lain
        // menerima tombstone-nya lewat pull dan berkasnya tidak tertinggal di disk (ENT-P09, ENT-P11).
        if ($entity === RelaxplanEntity::Task || $entity === RelaxplanEntity::Note) {
            $ownerType = $entity === RelaxplanEntity::Task ? 'task' : 'note';

            DB::table('relaxplan_links')
                ->where('user_id', $userId)->where('owner_type', $ownerType)->where('owner_id', $id)->whereNull('deleted_at')
                ->update(['deleted_at' => $stamp, 'updated_at' => $stamp]);

            $paths = DB::table('relaxplan_attachments')
                ->where('user_id', $userId)->where('owner_type', $ownerType)->where('owner_id', $id)->whereNull('deleted_at')
                ->pluck('storage_path')->all();

            if ($paths !== []) {
                DB::table('relaxplan_attachments')
                    ->where('user_id', $userId)->where('owner_type', $ownerType)->where('owner_id', $id)->whereNull('deleted_at')
                    ->update(['deleted_at' => $stamp, 'updated_at' => $stamp]);

                // Berkas dibuang setelah commit: bila transaksi dibatalkan, berkas tidak hilang dari baris yang tersisa.
                DB::afterCommit(static function () use ($paths): void {
                    Storage::disk('local')->delete($paths);
                });
            }
        }

        // Schema ENT-P01: tugas dan rencana dari kategori yang dihapus menjadi "Tanpa kategori".
        if ($entity === RelaxplanEntity::Category) {
            foreach (['relaxplan_tasks', 'relaxplan_plans', 'relaxplan_notes'] as $child) {
                DB::table($child)->where('user_id', $userId)->where('category_id', $id)->whereNull('deleted_at')
                    ->update(['category_id' => null, 'updated_at' => $stamp]);
            }
        }

        return SyncTime::toIso($now);
    }

    /**
     * Baris milik pengguna ini, atau null. ID yang sudah dipakai pengguna lain ditolak dengan pesan yang sama
     * seperti ID tak valid, supaya keberadaannya tidak bocor.
     */
    private function find(User $user, RelaxplanEntity $entity, string $id): ?object
    {
        if ($entity->isSettings()) {
            return DB::table($entity->table())->where('user_id', $user->getKey())->first();
        }

        $row = DB::table($entity->table())->where('id', $id)->first();

        if ($row !== null && (int) $row->user_id !== (int) $user->getKey()) {
            throw ValidationException::withMessages(['id' => ['ID tidak valid.']]);
        }

        return $row;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function assertReferencesExist(User $user, RelaxplanEntity $entity, array $validated): void
    {
        foreach ($entity->references() as $column => $parent) {
            $value = $validated[$column] ?? null;

            if ($value === null) {
                continue;
            }

            $exists = DB::table($parent->table())
                ->where('user_id', $user->getKey())
                ->where('id', $value)
                ->exists();

            if (! $exists) {
                throw ValidationException::withMessages([$column => ['Data induknya belum ada di server.']]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function applyCategoryRules(?object $existing, array $validated): array
    {
        // Hanya server yang membuat kategori bawaan; klien tidak bisa menandai atau melepas penandanya.
        unset($validated['is_default']);

        if ($existing !== null && (bool) $existing->is_default
            && isset($validated['name']) && $validated['name'] !== $existing->name) {
            throw ValidationException::withMessages(['name' => ['Nama kategori bawaan tidak bisa diganti.']]);
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function applyTaskRules(?object $existing, array $validated, CarbonImmutable $now): array
    {
        $dueDate = array_key_exists('due_date', $validated) ? $validated['due_date'] : ($existing->due_date ?? null);
        $dueTime = array_key_exists('due_time', $validated) ? $validated['due_time'] : ($existing->due_time ?? null);

        if ($dueTime !== null && $dueDate === null) {
            throw ValidationException::withMessages(['due_time' => ['Jam tenggat butuh tanggal tenggat.']]);
        }

        // Fase 2 (ENT-P03, TASK-P070): blok jam Jadwal. Hari blok = `due_date`; jam mengambang dan tidak melewati
        // tengah malam [Assumption, OQ-P36]. Nilai yang tidak dikirim memakai nilai lama, seperti `due_time` di atas.
        $startTime = array_key_exists('start_time', $validated) ? $validated['start_time'] : ($existing->start_time ?? null);
        $endTime = array_key_exists('end_time', $validated) ? $validated['end_time'] : ($existing->end_time ?? null);

        if ($startTime !== null && $dueDate === null) {
            throw ValidationException::withMessages(['start_time' => ['Jam mulai butuh tanggal tugas.']]);
        }

        if ($endTime !== null && $startTime === null) {
            throw ValidationException::withMessages(['end_time' => ['Jam selesai butuh jam mulai.']]);
        }

        if ($startTime !== null && $endTime !== null
            && strcmp($this->normalizeTime((string) $startTime), $this->normalizeTime((string) $endTime)) >= 0) {
            throw ValidationException::withMessages(['end_time' => ['Jam selesai harus setelah jam mulai.']]);
        }

        // ENT-P03: status 2 mengisi `completed_at`; kembali ke 0 atau 1 mengosongkannya.
        $status = array_key_exists('status', $validated) ? (int) $validated['status'] : (int) ($existing->status ?? 0);

        if ($status === 2) {
            $completed = array_key_exists('completed_at', $validated) ? $validated['completed_at'] : ($existing->completed_at ?? null);
            $validated['completed_at'] = $completed ?? SyncTime::toIso($now);
        } else {
            $validated['completed_at'] = null;
        }

        return $validated;
    }

    /** `H:i` atau `H:i:s` menjadi `H:i:s`, supaya dua jam dapat dibandingkan sebagai teks. */
    private function normalizeTime(string $value): string
    {
        return strlen($value) === 5 ? $value.':00' : $value;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function applySubtaskRules(User $user, string $id, array $validated): array
    {
        $max = (int) config('relaxboss.relaxplan.subtasks_max');

        // Hitung subtugas aktif lain pada tugas tujuan (tanpa baris ini), jadi mengubah yang sudah ada tetap lolos.
        $others = DB::table('relaxplan_subtasks')
            ->where('user_id', $user->getKey())
            ->where('task_id', $validated['task_id'])
            ->whereNull('deleted_at')
            ->where('id', '!=', $id)
            ->count();

        if ($others >= $max) {
            throw ValidationException::withMessages(['task_id' => ["Subtugas sudah mencapai batas {$max} per tugas."]]);
        }

        return $validated;
    }

    /**
     * Tautan lampiran (ENT-P11): pemiliknya harus tugas atau catatan hidup milik pengguna, dan jumlah tautan aktif
     * per pemilik dibatasi `links_per_item` (OQ-P81c `[Assumption]`). Tautan tidak ikut batas berkas (OQ-P81e).
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function applyLinkRules(User $user, string $id, array $validated): array
    {
        $ownerType = (string) $validated['owner_type'];
        $ownerId = Str::lower((string) $validated['owner_id']);

        $ownerExists = DB::table($ownerType === 'note' ? 'relaxplan_notes' : 'relaxplan_tasks')
            ->where('user_id', $user->getKey())->where('id', $ownerId)->whereNull('deleted_at')->exists();

        if (! $ownerExists) {
            throw ValidationException::withMessages(['owner_id' => ['Data induknya belum ada di server.']]);
        }

        $max = (int) config('relaxboss.relaxplan.links_per_item');

        $others = DB::table('relaxplan_links')
            ->where('user_id', $user->getKey())
            ->where('owner_type', $ownerType)->where('owner_id', $ownerId)
            ->whereNull('deleted_at')
            ->where('id', '!=', $id)
            ->count();

        if ($others >= $max) {
            throw ValidationException::withMessages(['owner_id' => ["Tautan sudah mencapai batas {$max} per tugas atau catatan."]]);
        }

        $validated['owner_id'] = $ownerId;

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function toStorage(RelaxplanEntity $entity, array $validated): array
    {
        $types = $entity->columns();
        $attributes = [];

        foreach ($validated as $column => $value) {
            if (! isset($types[$column])) {
                continue;
            }

            $attributes[$column] = $value === null ? null : match ($types[$column]) {
                'int' => (int) $value,
                'bool' => (int) (bool) $value,
                'time' => strlen((string) $value) === 5 ? $value.':00' : (string) $value,
                'timestamp' => SyncTime::toDb(SyncTime::fromDb((string) $value)),
                default => (string) $value,
            };
        }

        // Kolom `reminder_offsets` tidak boleh null; kosong berarti tanpa pengingat.
        if ($entity === RelaxplanEntity::Settings && array_key_exists('reminder_offsets', $attributes) && $attributes['reminder_offsets'] === null) {
            $attributes['reminder_offsets'] = '';
        }

        return $attributes;
    }

    private function currentUpdatedAt(User $user, RelaxplanEntity $entity, string $id): ?string
    {
        $query = DB::table($entity->table())->where('user_id', $user->getKey());

        if (! $entity->isSettings()) {
            $query->where('id', $id);
        }

        $value = $query->value('updated_at');

        return $value === null ? null : SyncTime::toIso(SyncTime::fromDb((string) $value));
    }

    /**
     * Waktu server untuk satu penulisan. Dijamin lebih besar dari panggilan sebelumnya pada instance ini,
     * sehingga dua baris dalam satu permintaan tidak pernah berbagi `updated_at` yang persis sama.
     */
    private function tick(): CarbonImmutable
    {
        $now = SyncTime::now();

        if ($this->lastTick !== null && $now->lessThanOrEqualTo($this->lastTick)) {
            $now = $this->lastTick->addMicroseconds(1);
        }

        return $this->lastTick = $now;
    }

    /**
     * @param  array<string, mixed>|null  $error
     * @return array<string, mixed>
     */
    private function result(string $mutationId, string $status, RelaxplanEntity $entity, string $id, ?string $updatedAt, ?array $error): array
    {
        return [
            'mutation_id' => $mutationId,
            'status' => $status,
            'entity' => $entity->value,
            'id' => $id,
            'updated_at' => $updatedAt,
            'error' => $error,
        ];
    }
}
