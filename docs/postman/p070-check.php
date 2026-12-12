<?php

// TASK-P070: pemeriksaan manual pembersihan `relaxplan:prune-tombstones` untuk `relaxplan_focus_sessions`, skema
// baru, dan hapus akun. Dijalankan DI DALAM tinker:
//   php artisan tinker
//   include 'docs/postman/p070-check.php';
// Hanya akun @example.test (RULE-008). Aman diulang: akun p070chk-* lama dihapus dulu. Tidak membuat token atau
// memanggil API. Mencetak PASS atau FAIL per pemeriksaan dan ringkasan di akhir.

use App\Actions\Account\DeleteUserAccount;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

$p070fail = 0;
$p070check = function (string $name, bool $ok) use (&$p070fail): void {
    echo ($ok ? 'PASS ' : 'FAIL ').$name."\n";
    if (! $ok) {
        $p070fail++;
    }
};

User::where('email', 'like', 'p070chk-%@example.test')->get()->each(function (User $u): void {
    $u->tokens()->delete();
    User::whereKey($u->id)->delete();
});

// 1. Skema
echo "\n== skema ==\n";
$p070check('relaxplan_tasks: kolom start_time dan end_time', Schema::hasColumns('relaxplan_tasks', ['start_time', 'end_time']));
$p070check('relaxplan_settings: empat kolom Pomodoro', Schema::hasColumns('relaxplan_settings', ['pomodoro_focus_minutes', 'pomodoro_short_break_minutes', 'pomodoro_long_break_minutes', 'pomodoro_cycles']));
$p070check('relaxplan_focus_sessions: semua kolom ENT-P07', Schema::hasColumns('relaxplan_focus_sessions', ['id', 'user_id', 'task_id', 'kind', 'planned_seconds', 'actual_seconds', 'started_at', 'ended_at', 'completed', 'created_at', 'updated_at', 'deleted_at']));

$a = User::factory()->create(['email' => 'p070chk-a@example.test']);
$b = User::factory()->create(['email' => 'p070chk-b@example.test']);

// Bawaan Pomodoro pada baris pengaturan baru
DB::table('relaxplan_settings')->insert(['user_id' => $a->id, 'created_at' => now('UTC'), 'updated_at' => now('UTC')]);
$s = DB::table('relaxplan_settings')->where('user_id', $a->id)->first();
$p070check('bawaan Pomodoro 25, 5, 15, 4', (int) $s->pomodoro_focus_minutes === 25 && (int) $s->pomodoro_short_break_minutes === 5 && (int) $s->pomodoro_long_break_minutes === 15 && (int) $s->pomodoro_cycles === 4);

$now = now('UTC');
$old = $now->copy()->subDays(120)->format('Y-m-d H:i:s.u');
$fresh = $now->copy()->subDays(10)->format('Y-m-d H:i:s.u');
$id = fn (): string => (string) Str::uuid();

$seed = function (User $u, string $label) use ($old, $fresh, $id): array {
    $ids = ['taskOld' => $id(), 'taskLive' => $id(), 'sOnOld' => $id(), 'sOnLive' => $id(), 'sNone' => $id(), 'sTombOld' => $id(), 'sTombFresh' => $id()];
    $base = fn (array $row, string $created): array => $row + ['user_id' => $u->id, 'created_at' => $created, 'updated_at' => $created];
    $session = fn (string $key, ?string $taskId, ?string $deletedAt, string $created): array => $base([
        'id' => $ids[$key], 'task_id' => $taskId, 'kind' => 'focus', 'planned_seconds' => 1500, 'actual_seconds' => 1500,
        'started_at' => $created, 'ended_at' => $created, 'completed' => true, 'deleted_at' => $deletedAt,
    ], $created);

    DB::table('relaxplan_tasks')->insert($base(['id' => $ids['taskOld'], 'title' => "[DEMO] {$label} tugas lama", 'deleted_at' => $old], $old));
    DB::table('relaxplan_tasks')->insert($base(['id' => $ids['taskLive'], 'title' => "[DEMO] {$label} tugas hidup"], $fresh));

    foreach ([
        $session('sOnOld', $ids['taskOld'], null, $fresh),
        $session('sOnLive', $ids['taskLive'], null, $fresh),
        $session('sNone', null, null, $fresh),
        $session('sTombOld', $ids['taskLive'], $old, $old),
        $session('sTombFresh', $ids['taskLive'], $fresh, $fresh),
    ] as $row) {
        DB::table('relaxplan_focus_sessions')->insert($row);
    }

    return $ids;
};

$ia = $seed($a, 'A');
$ib = $seed($b, 'B');

// 2. Prune
echo "\n== relaxplan:prune-tombstones ==\n";
$beforeOnLive = (string) DB::table('relaxplan_focus_sessions')->where('id', $ia['sOnLive'])->value('updated_at');
$beforeOnOld = (string) DB::table('relaxplan_focus_sessions')->where('id', $ia['sOnOld'])->value('updated_at');
Artisan::call('relaxplan:prune-tombstones');
echo Artisan::output();

$has = fn (string $table, string $key): bool => DB::table($table)->where('id', $key)->exists();

$p070check('tombstone sesi 120 hari dibuang (A)', ! $has('relaxplan_focus_sessions', $ia['sTombOld']));
$p070check('tombstone sesi 10 hari tetap (A)', $has('relaxplan_focus_sessions', $ia['sTombFresh']));
$p070check('sesi hidup tetap: pada tugas kedaluwarsa, tugas hidup, dan tanpa tugas (A)', $has('relaxplan_focus_sessions', $ia['sOnOld']) && $has('relaxplan_focus_sessions', $ia['sOnLive']) && $has('relaxplan_focus_sessions', $ia['sNone']));
$p070check('tugas kedaluwarsa dibuang (A)', ! $has('relaxplan_tasks', $ia['taskOld']));
$onOld = DB::table('relaxplan_focus_sessions')->where('id', $ia['sOnOld'])->first();
$p070check('sesi pada tugas kedaluwarsa: task_id dikosongkan', $onOld->task_id === null);
$p070check('sesi pada tugas kedaluwarsa: updated_at naik (agar ikut pull)', (string) $onOld->updated_at > $beforeOnOld);
$onLive = DB::table('relaxplan_focus_sessions')->where('id', $ia['sOnLive'])->first();
$p070check('sesi pada tugas hidup: task_id dan updated_at tidak berubah', $onLive->task_id === $ia['taskLive'] && (string) $onLive->updated_at === $beforeOnLive);
$p070check('pembersihan juga berlaku untuk pengguna B', ! $has('relaxplan_focus_sessions', $ib['sTombOld']) && $has('relaxplan_focus_sessions', $ib['sOnLive']));

Artisan::call('relaxplan:prune-tombstones');
$p070check('dijalankan ulang: tidak ada yang dibuang (idempoten)', str_contains(Artisan::output(), 'Baris dibuang: 0.'));

// 3. Hapus akun A: sesi A hilang, sesi B utuh
echo "\n== hapus akun (DeleteUserAccount) ==\n";
$countFor = fn (int $userId): int => DB::table('relaxplan_focus_sessions')->where('user_id', $userId)->count();
$beforeB = $countFor($b->id);
$p070check('sebelum hapus: A punya sesi fokus', $countFor($a->id) > 0);

app(DeleteUserAccount::class)->handle($a->fresh(), 'password');

$p070check('sesudah hapus: nol sesi fokus milik A', $countFor($a->id) === 0);
$p070check('sesi B tidak berubah', $countFor($b->id) === $beforeB && $beforeB > 0);

// Bersihkan akun uji
User::where('email', 'like', 'p070chk-%@example.test')->get()->each(function (User $u): void {
    $u->tokens()->delete();
    User::whereKey($u->id)->delete();
});

echo "\n".($p070fail === 0 ? 'SEMUA PASS' : "ADA YANG FAIL ({$p070fail})")."\n";
