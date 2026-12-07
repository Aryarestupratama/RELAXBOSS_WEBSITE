<?php

declare(strict_types=1);

namespace App\Actions\Relaxplan;

use App\Models\User;
use App\Support\Relaxplan\SyncTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Membuat empat kategori bawaan Relaxplan (Schema ENT-P01) bila pengguna belum punya satu pun.
 *
 * Dipanggil pada pull penuh (tanpa kursor), jadi pengguna baru langsung punya kategori tanpa langkah lain
 * (OQ-P15). Idempoten: pemanggilan berikutnya tidak membuat apa-apa. Kategori bawaan tidak bisa dihapus,
 * jadi "belum punya" berarti benar-benar belum pernah disemai. UUID dibuat server.
 */
final class SeedDefaultCategories
{
    private const DEFAULTS = [
        ['name' => 'Kuliah', 'color_key' => 'sky', 'icon_key' => 'graduation-cap'],
        ['name' => 'Organisasi', 'color_key' => 'lavender', 'icon_key' => 'users'],
        ['name' => 'Pribadi', 'color_key' => 'mint', 'icon_key' => 'heart'],
        ['name' => 'Istirahat dan Kesehatan', 'color_key' => 'peach', 'icon_key' => 'moon'],
    ];

    /**
     * @return bool true bila kategori baru dibuat
     */
    public function handle(User $user): bool
    {
        return DB::transaction(function () use ($user): bool {
            // Mengunci baris pengguna agar dua pull pertama yang bersamaan tidak membuat bawaan ganda.
            DB::table('users')->where('id', $user->getKey())->lockForUpdate()->value('id');

            $exists = DB::table('relaxplan_categories')
                ->where('user_id', $user->getKey())
                ->where('is_default', true)
                ->exists();

            if ($exists) {
                return false;
            }

            // Cap waktu dimundurkan melewati jeda pull (`settle_seconds`) supaya bawaan ikut terkirim pada pull
            // pertama itu juga. Aman: barisnya sudah commit sebelum kueri pull, dan penyemaian selalu terjadi
            // pada pull penuh, sebelum pengguna ini punya kursor di perangkat mana pun.
            $settle = (int) config('relaxboss.relaxplan.sync.settle_seconds');
            $stamp = SyncTime::toDb(SyncTime::now()->subSeconds($settle + 1));

            foreach (self::DEFAULTS as $order => $category) {
                DB::table('relaxplan_categories')->insert($category + [
                    'id' => (string) Str::uuid(),
                    'user_id' => $user->getKey(),
                    'sort_order' => $order,
                    'is_default' => true,
                    'created_at' => $stamp,
                    'updated_at' => $stamp,
                    'deleted_at' => null,
                ]);
            }

            return true;
        });
    }
}
