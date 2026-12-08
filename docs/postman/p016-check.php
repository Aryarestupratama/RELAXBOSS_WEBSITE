<?php

// TASK-P016: pemeriksaan manual `relaxplan:prune-tombstones` dan hapus akun. Dijalankan DI DALAM tinker:
//   php artisan tinker
//   include 'docs/postman/p016-check.php';
// Hanya akun @example.test (RULE-008). Aman diulang: akun p016-* lama dihapus dulu. Tidak membuat token atau
// memanggil API. Mencetak PASS atau FAIL per pemeriksaan dan ringkasan di akhir.

use App\Actions\Account\DeleteUserAccount;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

$tables = ['relaxplan_subtasks', 'relaxplan_tasks', 'relaxplan_plans', 'relaxplan_categories', 'relaxplan_settings', 'relaxplan_mutations', 'relaxplan_split_requests'];
$p016fail = 0;
$p016check = function (string $name, bool $ok) use (&$p016fail): void {
    echo ($ok ? 'PASS ' : 'FAIL ').$name."\n";
    if (! $ok) {
        $p016fail++;
    }
};

User::where('email', 'like', 'p016-%@example.test')->get()->each(function (User $u): void {
    $u->tokens()->delete();
    User::whereKey($u->id)->delete();
});

$a = User::factory()->create(['email' => 'p016-a@example.test']);
$b = User::factory()->create(['email' => 'p016-b@example.test']);

$now = now('UTC');
$old = $now->copy()->subDays(120)->format('Y-m-d H:i:s.u');
$fresh = $now->copy()->subDays(10)->format('Y-m-d H:i:s.u');
$id = fn (): string => (string) Str::uuid();

$seed = function (User $u, string $label) use ($old, $fresh, $id): array {
    $ids = ['catOld' => $id(), 'catFresh' => $id(), 'planOld' => $id(), 'taskOld' => $id(), 'taskLive' => $id(), 'taskFresh' => $id(), 'subOld' => $id(), 'subLive' => $id()];
    $base = fn (array $row, string $created): array => $row + ['user_id' => $u->id, 'created_at' => $created, 'updated_at' => $created];

    // Satu insert per baris: tiap baris punya kumpulan kolom yang berbeda.
    foreach ([
        $base(['id' => $ids['catOld'], 'name' => "[DEMO] {$label} lama", 'color_key' => 'sky', 'icon_key' => 'book', 'deleted_at' => $old], $old),
        $base(['id' => $ids['catFresh'], 'name' => "[DEMO] {$label} baru", 'color_key' => 'mint', 'icon_key' => 'book', 'deleted_at' => $fresh], $fresh),
    ] as $row) {
        DB::table('relaxplan_categories')->insert($row);
    }
    DB::table('relaxplan_plans')->insert($base(['id' => $ids['planOld'], 'title' => "[DEMO] {$label} rencana", 'start_date' => '2026-01-01', 'end_date' => '2026-01-05', 'minutes_per_day' => 60, 'method_key' => 'demo', 'deleted_at' => $old], $old));
    foreach ([
        $base(['id' => $ids['taskOld'], 'title' => "[DEMO] {$label} tugas lama", 'deleted_at' => $old], $old),
        $base(['id' => $ids['taskLive'], 'title' => "[DEMO] {$label} tugas hidup", 'category_id' => $ids['catOld'], 'plan_id' => $ids['planOld']], $fresh),
        $base(['id' => $ids['taskFresh'], 'title' => "[DEMO] {$label} tugas baru", 'deleted_at' => $fresh], $fresh),
    ] as $row) {
        DB::table('relaxplan_tasks')->insert($row);
    }
    foreach ([
        $base(['id' => $ids['subOld'], 'task_id' => $ids['taskOld'], 'title' => "[DEMO] {$label} sub lama", 'deleted_at' => $old], $old),
        $base(['id' => $ids['subLive'], 'task_id' => $ids['taskLive'], 'title' => "[DEMO] {$label} sub hidup"], $fresh),
    ] as $row) {
        DB::table('relaxplan_subtasks')->insert($row);
    }
    DB::table('relaxplan_settings')->insert(['user_id' => $u->id, 'created_at' => $fresh, 'updated_at' => $fresh]);
    DB::table('relaxplan_mutations')->insert([
        ['user_id' => $u->id, 'mutation_id' => $id(), 'entity' => 'task', 'applied_at' => $old],
        ['user_id' => $u->id, 'mutation_id' => $id(), 'entity' => 'task', 'applied_at' => $fresh],
    ]);
    DB::table('relaxplan_split_requests')->insert(['user_id' => $u->id, 'created_at' => $fresh, 'success' => true, 'ai_text' => false, 'days_count' => 3, 'duration_ms' => 100]);

    return $ids;
};

$ia = $seed($a, 'A');
$ib = $seed($b, 'B');

// 1. Prune
echo "\n== relaxplan:prune-tombstones ==\n";
$beforeUpdated = DB::table('relaxplan_tasks')->where('id', $ia['taskLive'])->value('updated_at');
Artisan::call('relaxplan:prune-tombstones');
echo Artisan::output();

$has = fn (string $table, string $key): bool => DB::table($table)->where('id', $key)->exists();

$p016check('tombstone lama dibuang: subtugas, tugas (A)', ! $has('relaxplan_subtasks', $ia['subOld']) && ! $has('relaxplan_tasks', $ia['taskOld']));
$p016check('tombstone lama dibuang: rencana dan kategori (A)', ! $has('relaxplan_plans', $ia['planOld']) && ! $has('relaxplan_categories', $ia['catOld']));
$p016check('tombstone baru (10 hari) tetap: tugas dan kategori (A)', $has('relaxplan_tasks', $ia['taskFresh']) && $has('relaxplan_categories', $ia['catFresh']));
$p016check('tugas dan subtugas hidup tetap (A)', $has('relaxplan_tasks', $ia['taskLive']) && $has('relaxplan_subtasks', $ia['subLive']));
$live = DB::table('relaxplan_tasks')->where('id', $ia['taskLive'])->first();
$p016check('tugas hidup: category_id dan plan_id dikosongkan', $live->category_id === null && $live->plan_id === null);
$p016check('tugas hidup: updated_at naik (agar ikut pull)', (string) $live->updated_at > (string) $beforeUpdated);
$p016check('catatan mutasi 120 hari dibuang, 10 hari tetap (A)', DB::table('relaxplan_mutations')->where('user_id', $a->id)->count() === 1);
$p016check('pembersihan juga berlaku untuk pengguna B', ! $has('relaxplan_tasks', $ib['taskOld']) && $has('relaxplan_tasks', $ib['taskLive']));

Artisan::call('relaxplan:prune-tombstones');
$p016check('dijalankan ulang: tidak ada yang dibuang (idempoten)', str_contains(Artisan::output(), 'Baris dibuang: 0.'));

// 2. Hapus akun A: semua baris Relaxplan A hilang, B utuh
echo "\n== hapus akun (DeleteUserAccount) ==\n";
$countFor = function (int $userId) use ($tables): int {
    return array_sum(array_map(fn (string $t): int => DB::table($t)->where('user_id', $userId)->count(), $tables));
};
$beforeB = $countFor($b->id);
$p016check('sebelum hapus: A punya baris Relaxplan', $countFor($a->id) > 0);

app(DeleteUserAccount::class)->handle($a->fresh(), 'password');

$p016check('sesudah hapus: nol baris relaxplan_* milik A', $countFor($a->id) === 0);
$p016check('data B tidak berubah', $countFor($b->id) === $beforeB && $beforeB > 0);

// Bersihkan akun uji
User::where('email', 'like', 'p016-%@example.test')->get()->each(function (User $u): void {
    $u->tokens()->delete();
    User::whereKey($u->id)->delete();
});

echo "\n".($p016fail === 0 ? 'SEMUA PASS' : "ADA YANG FAIL ({$p016fail})")."\n";
