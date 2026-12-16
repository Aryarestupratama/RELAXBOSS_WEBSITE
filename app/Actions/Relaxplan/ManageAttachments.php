<?php

declare(strict_types=1);

namespace App\Actions\Relaxplan;

use App\Exceptions\AttachmentRejectedException;
use App\Models\User;
use App\Support\Relaxplan\AttachmentType;
use App\Support\Relaxplan\SyncTime;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Lampiran berkas Relaxplan (ENT-P09; API-P004 sampai API-P006 dan API-P011; TASK-P099).
 *
 * Berkas disimpan di disk privat `local` pada `relaxplan/attachments/{user_id}/{id}` (tanpa ekstensi, nama asli
 * hanya di basis data) dan hanya disajikan kepada pemiliknya lewat API (RULE-P042). Hapus menaruh tombstone
 * (`deleted_at`, `updated_at`) supaya perangkat lain menerimanya lewat pull, dan membuang berkasnya. Berkas
 * terhapus tidak dihitung kuota (OQ-P81d). Nama berkas, tipe, dan isi tidak masuk log (RULE-040).
 */
final class ManageAttachments
{
    /**
     * @return array{attachment: array<string, mixed>, created: bool, quota: array<string, int>}
     *
     * @throws AttachmentRejectedException
     */
    public function store(User $user, string $id, string $ownerType, string $ownerId, UploadedFile $file): array
    {
        $id = Str::lower($id);
        $ownerId = Str::lower($ownerId);
        $size = (int) $file->getSize();

        if ($size > $this->maxBytes()) {
            throw new AttachmentRejectedException('file_too_large', 'Berkas terlalu besar. Maksimal '.$this->megabytes($this->maxBytes()).' MB.', 413);
        }

        if ($size < 1) {
            throw new AttachmentRejectedException('validation_failed', 'Berkas kosong tidak bisa dilampirkan.', 422);
        }

        $mime = AttachmentType::detect($file);

        if ($mime === null) {
            throw new AttachmentRejectedException('unsupported_type', 'Jenis berkas ini belum bisa dilampirkan. Pakai foto (JPG atau PNG), PDF, Excel (xlsx), atau Word (docx).', 415);
        }

        $path = $this->directory((int) $user->getKey()).'/'.$id;
        $stored = false;

        try {
            $result = DB::transaction(function () use ($user, $id, $ownerType, $ownerId, $file, $size, $mime, $path, &$stored): array {
                // Satu pengguna, satu antrean: kunci baris pengguna agar dua unggahan serentak tidak melewati kuota.
                DB::table('users')->where('id', $user->getKey())->lockForUpdate()->value('id');

                $existing = DB::table('relaxplan_attachments')->where('id', $id)->first();

                if ($existing !== null) {
                    if ((int) $existing->user_id !== (int) $user->getKey()) {
                        throw new AttachmentRejectedException('validation_failed', 'ID tidak valid.', 422);
                    }

                    // Unggah ulang dengan ID yang sama (antrean offline): sudah ada, jawab objek yang sama.
                    if ($existing->deleted_at === null && $existing->owner_type === $ownerType && $existing->owner_id === $ownerId) {
                        return ['row' => $existing, 'created' => false];
                    }

                    throw new AttachmentRejectedException('conflict', 'ID lampiran ini sudah dipakai.', 409);
                }

                $this->assertOwnerExists($user, $ownerType, $ownerId);

                $perItem = (int) config('relaxboss.relaxplan.attachments_per_item');
                $count = DB::table('relaxplan_attachments')
                    ->where('user_id', $user->getKey())->where('owner_type', $ownerType)->where('owner_id', $ownerId)
                    ->whereNull('deleted_at')->count();

                if ($count >= $perItem) {
                    throw new AttachmentRejectedException('attachments_limit', "Lampiran berkas sudah mencapai batas {$perItem} per tugas atau catatan.", 422);
                }

                $used = $this->usedBytes((int) $user->getKey());
                $limit = (int) config('relaxboss.relaxplan.attachments_quota_bytes');

                if ($used + $size > $limit) {
                    throw new AttachmentRejectedException(
                        'quota_exceeded',
                        'Ruang lampiranmu penuh. Kamu bisa menyimpan tautan sebagai gantinya.',
                        422,
                        ['quota' => $this->quotaPayload($used)],
                    );
                }

                if (! Storage::disk('local')->putFileAs($this->directory((int) $user->getKey()), $file, $id)) {
                    throw new \RuntimeException('Lampiran gagal disimpan.');
                }
                $stored = true;

                $stamp = SyncTime::toDb(SyncTime::now());

                DB::table('relaxplan_attachments')->insert([
                    'id' => $id,
                    'user_id' => $user->getKey(),
                    'owner_type' => $ownerType,
                    'owner_id' => $ownerId,
                    'original_name' => $this->cleanName($file->getClientOriginalName()),
                    'mime' => $mime,
                    'size_bytes' => $size,
                    'storage_path' => $path,
                    'created_at' => $stamp,
                    'updated_at' => $stamp,
                    'deleted_at' => null,
                ]);

                return ['row' => DB::table('relaxplan_attachments')->where('id', $id)->first(), 'created' => true];
            });
        } catch (Throwable $e) {
            // Galat setelah berkas tertulis (mis. commit gagal): jangan tinggalkan berkas yatim.
            if ($stored) {
                Storage::disk('local')->delete($path);
            }

            throw $e;
        }

        return [
            'attachment' => $this->present($result['row']),
            'created' => $result['created'],
            'quota' => $this->quotaPayload($this->usedBytes((int) $user->getKey())),
        ];
    }

    /** Baris milik pengguna yang masih hidup, atau null. */
    public function find(User $user, string $id): ?object
    {
        $row = DB::table('relaxplan_attachments')
            ->where('user_id', $user->getKey())->where('id', Str::lower($id))->whereNull('deleted_at')->first();

        return $row === null || ! Storage::disk('local')->exists((string) $row->storage_path) ? null : $row;
    }

    /** Idempoten: yang tidak ada atau sudah terhapus dianggap berhasil. */
    public function delete(User $user, string $id): void
    {
        $row = DB::table('relaxplan_attachments')
            ->where('user_id', $user->getKey())->where('id', Str::lower($id))->whereNull('deleted_at')->first();

        if ($row === null) {
            return;
        }

        $stamp = SyncTime::toDb(SyncTime::now());

        DB::table('relaxplan_attachments')->where('id', $row->id)->update(['deleted_at' => $stamp, 'updated_at' => $stamp]);
        Storage::disk('local')->delete((string) $row->storage_path);
    }

    /**
     * Tombstone semua lampiran satu pemilik (tugas atau catatan yang dihapus) dan buang berkasnya setelah commit.
     * Dipanggil dari dalam transaksi `ApplySyncMutations`.
     */
    public function tombstoneForOwner(int $userId, string $ownerType, string $ownerId, string $stamp): void
    {
        $query = DB::table('relaxplan_attachments')
            ->where('user_id', $userId)->where('owner_type', $ownerType)->where('owner_id', $ownerId)->whereNull('deleted_at');

        $paths = (clone $query)->pluck('storage_path')->all();

        if ($paths === []) {
            return;
        }

        $query->update(['deleted_at' => $stamp, 'updated_at' => $stamp]);

        DB::afterCommit(static function () use ($paths): void {
            Storage::disk('local')->delete($paths);
        });
    }

    /** Hapus akun: berkas ada di luar cascade basis data (barisnya ikut terhapus lewat FK). */
    public function purgeUserFiles(int $userId): void
    {
        Storage::disk('local')->deleteDirectory($this->directory($userId));
    }

    /** @return array<string, int> */
    public function quota(User $user): array
    {
        return $this->quotaPayload($this->usedBytes((int) $user->getKey()));
    }

    /** @return array<string, int> */
    private function quotaPayload(int $used): array
    {
        $limit = (int) config('relaxboss.relaxplan.attachments_quota_bytes');

        return [
            'used_bytes' => $used,
            'limit_bytes' => $limit,
            'remaining_bytes' => max(0, $limit - $used),
            'file_max_bytes' => $this->maxBytes(),
            'per_item_max' => (int) config('relaxboss.relaxplan.attachments_per_item'),
            'links_per_item_max' => (int) config('relaxboss.relaxplan.links_per_item'),
        ];
    }

    private function usedBytes(int $userId): int
    {
        return (int) DB::table('relaxplan_attachments')->where('user_id', $userId)->whereNull('deleted_at')->sum('size_bytes');
    }

    private function assertOwnerExists(User $user, string $ownerType, string $ownerId): void
    {
        $table = $ownerType === 'note' ? 'relaxplan_notes' : 'relaxplan_tasks';

        $exists = DB::table($table)
            ->where('user_id', $user->getKey())->where('id', $ownerId)->whereNull('deleted_at')->exists();

        if (! $exists) {
            throw new AttachmentRejectedException('owner_not_found', 'Tugas atau catatannya belum ada di server. Sinkronkan dulu, lalu coba lagi.', 422);
        }
    }

    /** @return array<string, mixed> */
    private function present(object $row): array
    {
        return [
            'id' => (string) $row->id,
            'owner_type' => (string) $row->owner_type,
            'owner_id' => (string) $row->owner_id,
            'original_name' => (string) $row->original_name,
            'mime' => (string) $row->mime,
            'size_bytes' => (int) $row->size_bytes,
            'created_at' => SyncTime::toIso(SyncTime::fromDb((string) $row->created_at)),
            'updated_at' => SyncTime::toIso(SyncTime::fromDb((string) $row->updated_at)),
        ];
    }

    /** Nama aman untuk disimpan dan dipakai di header unduhan: tanpa jalur, tanpa karakter kontrol, maks. 200. */
    private function cleanName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = (string) preg_replace('/[\x00-\x1F\x7F"<>|:*?]/u', '', $name);
        $name = trim($name);

        if ($name === '' || $name === '.' || $name === '..') {
            return 'berkas';
        }

        return mb_strlen($name) > 200 ? mb_substr($name, -200) : $name;
    }

    private function directory(int $userId): string
    {
        return 'relaxplan/attachments/'.$userId;
    }

    private function maxBytes(): int
    {
        return (int) config('relaxboss.relaxplan.attachment_max_bytes');
    }

    private function megabytes(int $bytes): int
    {
        return (int) round($bytes / 1048576);
    }
}
