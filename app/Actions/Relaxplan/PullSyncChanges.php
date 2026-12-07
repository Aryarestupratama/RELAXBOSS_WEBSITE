<?php

declare(strict_types=1);

namespace App\Actions\Relaxplan;

use App\Enums\RelaxplanEntity;
use App\Models\User;
use App\Support\Relaxplan\SyncCursor;
use App\Support\Relaxplan\SyncTime;
use Illuminate\Support\Facades\DB;

/**
 * API-P001: perubahan milik pengguna sejak kursor, dari semua entitas, diurutkan `updated_at` naik lalu `id`.
 *
 * Setiap entitas dikueri sendiri (maksimal `limit + 1` baris, memakai indeks `(user_id, updated_at, id)`),
 * lalu digabung dan dipotong sebanyak `limit`. Baris yang dihapus dikirim sebagai tombstone (`deleted: true`,
 * `data: null`). `settings` berjumlah satu baris dan dikirim dengan `id` tetap `me` (OQ-P12).
 *
 * Perbandingan `id` memakai UUID huruf kecil, sehingga urutan basis data dan urutan PHP (`strcmp`) sama.
 */
final class PullSyncChanges
{
    public function __construct(private readonly SeedDefaultCategories $seedDefaultCategories) {}

    /**
     * @return array{changes: list<array<string, mixed>>, next_cursor: string|null, has_more: bool, server_time: string}
     */
    public function handle(User $user, ?SyncCursor $cursor, int $limit): array
    {
        // Pull penuh sekaligus menyemai kategori bawaan (idempoten), sebelum kueri agar ikut terkirim.
        if ($cursor === null) {
            $this->seedDefaultCategories->handle($user);
        }

        $now = SyncTime::now();
        $upper = SyncTime::toDb($now->subSeconds((int) config('relaxboss.relaxplan.sync.settle_seconds')));

        $rows = [];

        foreach (RelaxplanEntity::cases() as $entity) {
            foreach ($this->fetch($user, $entity, $cursor, $upper, $limit + 1) as $row) {
                $rows[] = $row;
            }
        }

        usort($rows, static fn (array $a, array $b): int => strcmp($a['sort_time'], $b['sort_time']) ?: strcmp($a['id'], $b['id']));

        $hasMore = count($rows) > $limit;
        $page = array_slice($rows, 0, $limit);
        $last = $page === [] ? null : $page[array_key_last($page)];

        // Tanpa perubahan baru, klien tetap memegang kursor lamanya (atau tanpa kursor bila belum punya).
        $next = $last === null
            ? $cursor?->encode()
            : (new SyncCursor(SyncTime::fromDb($last['sort_time']), $last['id']))->encode();

        return [
            'changes' => array_map(static fn (array $row): array => $row['change'], $page),
            'next_cursor' => $next,
            'has_more' => $hasMore,
            'server_time' => SyncTime::toIsoSeconds($now),
        ];
    }

    /**
     * @return list<array{sort_time: string, id: string, change: array<string, mixed>}>
     */
    private function fetch(User $user, RelaxplanEntity $entity, ?SyncCursor $cursor, string $upper, int $take): array
    {
        $settings = $entity->isSettings();

        $select = ['updated_at', ...array_keys($entity->columns())];
        $select[] = $settings ? DB::raw("'".RelaxplanEntity::SETTINGS_ID."' as id") : 'id';

        if (! $settings) {
            $select[] = 'deleted_at';
        }

        $query = DB::table($entity->table())
            ->select($select)
            ->where('user_id', $user->getKey())
            ->where('updated_at', '<=', $upper);

        if ($cursor !== null) {
            $after = SyncTime::toDb($cursor->updatedAt);

            if ($settings) {
                // Satu baris dengan id `me`: lebih besar dari kursor bila waktunya lebih baru, atau sama dan `me` > id kursor.
                $query->where('updated_at', strcmp(RelaxplanEntity::SETTINGS_ID, $cursor->id) > 0 ? '>=' : '>', $after);
            } else {
                $query->where(function ($q) use ($after, $cursor): void {
                    $q->where('updated_at', '>', $after)
                        ->orWhere(fn ($same) => $same->where('updated_at', $after)->where('id', '>', $cursor->id));
                });
            }
        }

        $query->orderBy('updated_at');

        if (! $settings) {
            $query->orderBy('id');
        }

        $result = [];

        foreach ($query->limit($take)->get() as $row) {
            $updated = SyncTime::fromDb((string) $row->updated_at);
            $deleted = ! $settings && $row->deleted_at !== null;

            $result[] = [
                'sort_time' => SyncTime::toDb($updated),
                'id' => (string) $row->id,
                'change' => [
                    'entity' => $entity->value,
                    'id' => (string) $row->id,
                    'deleted' => $deleted,
                    'updated_at' => SyncTime::toIso($updated),
                    'data' => $deleted ? null : $this->data($entity, $row),
                ],
            ];
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private function data(RelaxplanEntity $entity, object $row): array
    {
        $data = [];

        foreach ($entity->columns() as $column => $type) {
            $value = $row->{$column};

            $data[$column] = $value === null ? null : match ($type) {
                'int' => (int) $value,
                'bool' => (bool) $value,
                'time' => substr((string) $value, 0, 5),
                'timestamp' => SyncTime::toIso(SyncTime::fromDb((string) $value)),
                default => (string) $value,
            };
        }

        return $data;
    }
}
