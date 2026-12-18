<?php

// TASK-P121: pemeriksaan manual entitas sinkron `sleep_log` (tabel `relaxplan_sleep_logs`, ENT-P12): skema,
// validasi `data`, pull, pembersihan tombstone, dan hapus akun. Dijalankan DI DALAM tinker:
//   php artisan tinker
//   include 'docs/postman/p121-check.php';
// Hanya akun @example.test (RULE-008). Aman diulang: akun p121chk-* lama dihapus dulu. Tidak membuat token atau
// memanggil API. Mencetak PASS atau FAIL per pemeriksaan dan ringkasan di akhir.

use App\Actions\Account\DeleteUserAccount;
use App\Actions\Relaxplan\PullSyncChanges;
use App\Enums\RelaxplanEntity;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

$p121fail = 0;
$p121check = function (string $name, bool $ok) use (&$p121fail): void {
    echo ($ok ? 'PASS ' : 'FAIL ').$name."\n";
    if (! $ok) {
        $p121fail++;
    }
};

User::where('email', 'like', 'p121chk-%@example.test')->get()->each(function (User $u): void {
    $u->tokens()->delete();
    User::whereKey($u->id)->delete();
});

// 1. Skema dan entitas
echo "\n== skema ==\n";
$p121check('relaxplan_sleep_logs: semua kolom ENT-P12', Schema::hasColumns('relaxplan_sleep_logs', ['id', 'user_id', 'sleep_date', 'bedtime', 'wake_time', 'created_at', 'updated_at', 'deleted_at']));
$p121check('entitas sleep_log terdaftar ke tabel yang benar', RelaxplanEntity::from('sleep_log')->table() === 'relaxplan_sleep_logs');
$p121check('kolom entitas: sleep_date, bedtime, wake_time', array_keys(RelaxplanEntity::SleepLog->columns()) === ['sleep_date', 'bedtime', 'wake_time']);

// 2. Validasi data
echo "\n== validasi data ==\n";
$valid = fn (array $data): bool => ! Validator::make($data, RelaxplanEntity::SleepLog->rules($data), RelaxplanEntity::messages())->fails();
$p121check('data sah (H:i) diterima', $valid(['sleep_date' => '2026-12-18', 'bedtime' => '22:30', 'wake_time' => '06:00']));
$p121check('data sah (H:i:s) diterima', $valid(['sleep_date' => '2026-12-18', 'bedtime' => '22:30:00', 'wake_time' => '06:00:00']));
$p121check('lewat tengah malam atau sebelum tengah malam sama-sama sah', $valid(['sleep_date' => '2026-12-18', 'bedtime' => '00:30', 'wake_time' => '07:30']));
$p121check('jam bangun sama dengan jam tidur ditolak', ! $valid(['sleep_date' => '2026-12-18', 'bedtime' => '22:30', 'wake_time' => '22:30']));
$p121check('tanggal tidak valid ditolak', ! $valid(['sleep_date' => '18-12-2026', 'bedtime' => '22:30', 'wake_time' => '06:00']));
$p121check('jam tidak valid ditolak', ! $valid(['sleep_date' => '2026-12-18', 'bedtime' => '25:00', 'wake_time' => '06:00']));
$p121check('kolom wajib: tanpa bedtime ditolak', ! $valid(['sleep_date' => '2026-12-18', 'wake_time' => '06:00']));

$a = User::factory()->create(['email' => 'p121chk-a@example.test']);
$b = User::factory()->create(['email' => 'p121chk-b@example.test']);

$now = now('UTC');
$old = $now->copy()->subDays(120)->format('Y-m-d H:i:s.u');
$fresh = $now->copy()->subDays(10)->format('Y-m-d H:i:s.u');
$id = fn (): string => (string) Str::uuid();

$seed = function (User $u) use ($old, $fresh, $id): array {
    $ids = ['live' => $id(), 'tombOld' => $id(), 'tombFresh' => $id()];
    $row = fn (string $key, ?string $deletedAt, string $created): array => [
        'id' => $ids[$key], 'user_id' => $u->id, 'sleep_date' => '2026-12-10', 'bedtime' => '22:30:00', 'wake_time' => '06:00:00',
        'created_at' => $created, 'updated_at' => $created, 'deleted_at' => $deletedAt,
    ];

    foreach ([$row('live', null, $fresh), $row('tombOld', $old, $old), $row('tombFresh', $fresh, $fresh)] as $r) {
        DB::table('relaxplan_sleep_logs')->insert($r);
    }

    return $ids;
};

$ia = $seed($a);
$ib = $seed($b);

// 3. Pull
echo "\n== pull ==\n";
$pull = app(PullSyncChanges::class)->handle($a, null, 500);
$logs = array_values(array_filter($pull['changes'], static fn (array $c): bool => $c['entity'] === 'sleep_log'));
$ids = array_column($logs, 'id');
$p121check('pull memuat sleep_log hidup dan tombstone 10 hari milik A', in_array($ia['live'], $ids, true) && in_array($ia['tombFresh'], $ids, true));
$p121check('pull tidak memuat sleep_log milik B', ! in_array($ib['live'], $ids, true));
$live = array_values(array_filter($logs, static fn (array $c): bool => $c['id'] === $ia['live']))[0] ?? null;
$p121check('pull: data memuat sleep_date, bedtime, wake_time', $live !== null && ! $live['deleted'] && isset($live['data']['sleep_date'], $live['data']['bedtime'], $live['data']['wake_time']));

// 4. Prune
echo "\n== relaxplan:prune-tombstones ==\n";
Artisan::call('relaxplan:prune-tombstones');
echo Artisan::output();
$has = fn (string $key): bool => DB::table('relaxplan_sleep_logs')->where('id', $key)->exists();
$p121check('tombstone 120 hari dibuang (A dan B)', ! $has($ia['tombOld']) && ! $has($ib['tombOld']));
$p121check('tombstone 10 hari dan baris hidup tetap (A dan B)', $has($ia['tombFresh']) && $has($ia['live']) && $has($ib['tombFresh']) && $has($ib['live']));
Artisan::call('relaxplan:prune-tombstones');
$p121check('dijalankan ulang: tidak ada yang dibuang (idempoten)', str_contains(Artisan::output(), 'Baris dibuang: 0.'));

// 5. Hapus akun A: catatan A hilang, catatan B utuh
echo "\n== hapus akun (DeleteUserAccount) ==\n";
$countFor = fn (int $userId): int => DB::table('relaxplan_sleep_logs')->where('user_id', $userId)->count();
$beforeB = $countFor($b->id);
$p121check('sebelum hapus: A punya catatan tidur', $countFor($a->id) > 0);

app(DeleteUserAccount::class)->handle($a->fresh(), 'password');

$p121check('sesudah hapus: nol catatan tidur milik A', $countFor($a->id) === 0);
$p121check('catatan B tidak berubah', $countFor($b->id) === $beforeB && $beforeB > 0);

User::where('email', 'like', 'p121chk-%@example.test')->get()->each(function (User $u): void {
    $u->tokens()->delete();
    User::whereKey($u->id)->delete();
});

echo "\n".($p121fail === 0 ? 'SEMUA PASS' : "ADA YANG FAIL ({$p121fail})")."\n";
