<?php

// TASK-P158: pemeriksaan manual entitas sinkron `event_reminder` (tabel `relaxplan_event_reminders`, ENT-P13) dan
// kolom `relaxplan_tasks.repeat_rule`: skema, validasi `data`, push, pull, pembersihan tombstone, dan hapus akun.
// Jalankan SETELAH `php artisan migrate`, DI DALAM tinker:
//   php artisan tinker
//   include 'docs/postman/p158-check.php';
// Hanya akun @example.test (RULE-008). Aman diulang: akun p158chk-* lama dihapus dulu. Tidak membuat token atau
// memanggil API. Mencetak PASS atau FAIL per pemeriksaan dan ringkasan di akhir.

use App\Actions\Account\DeleteUserAccount;
use App\Actions\Relaxplan\ApplySyncMutations;
use App\Actions\Relaxplan\PullSyncChanges;
use App\Enums\RelaxplanEntity;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

$p158fail = 0;
$p158check = function (string $name, bool $ok) use (&$p158fail): void {
    echo ($ok ? 'PASS ' : 'FAIL ').$name."\n";
    if (! $ok) {
        $p158fail++;
    }
};

User::where('email', 'like', 'p158chk-%@example.test')->get()->each(function (User $u): void {
    $u->tokens()->delete();
    User::whereKey($u->id)->delete();
});

// 1. Skema dan entitas
echo "\n== skema ==\n";
$p158check('relaxplan_event_reminders: semua kolom ENT-P13', Schema::hasColumns('relaxplan_event_reminders', ['id', 'user_id', 'title', 'note', 'starts_on', 'starts_at', 'reminder_offsets', 'repeat_rule', 'created_at', 'updated_at', 'deleted_at']));
$p158check('relaxplan_tasks.repeat_rule ada', Schema::hasColumn('relaxplan_tasks', 'repeat_rule'));
$p158check('entitas event_reminder terdaftar ke tabel yang benar', RelaxplanEntity::from('event_reminder')->table() === 'relaxplan_event_reminders');
$p158check('kolom entitas: title, note, starts_on, starts_at, reminder_offsets, repeat_rule', array_keys(RelaxplanEntity::EventReminder->columns()) === ['title', 'note', 'starts_on', 'starts_at', 'reminder_offsets', 'repeat_rule']);
$p158check('kolom entitas task memuat repeat_rule', array_key_exists('repeat_rule', RelaxplanEntity::Task->columns()));

// 2. Validasi data
echo "\n== validasi data ==\n";
$titleMax = (int) config('relaxboss.relaxplan.title_max_chars');
$descMax = (int) config('relaxboss.relaxplan.description_max_chars');
$valid = fn (RelaxplanEntity $e, array $data): bool => ! Validator::make($data, $e->rules($data), RelaxplanEntity::messages())->fails();
$ev = ['title' => 'Rapat BEM', 'starts_on' => '2026-12-24'];
$rule = '{"freq":"weekly","byweekday":[1,3]}';

$p158check('acara berjam lengkap diterima', $valid(RelaxplanEntity::EventReminder, $ev + ['starts_at' => '14:30', 'note' => 'Bawa laptop', 'reminder_offsets' => '30,0', 'repeat_rule' => $rule]));
$p158check('acara jam H:i:s diterima', $valid(RelaxplanEntity::EventReminder, $ev + ['starts_at' => '14:30:00']));
$p158check('acara seharian (tanpa starts_at) diterima', $valid(RelaxplanEntity::EventReminder, $ev));
$p158check('starts_at null dan repeat_rule null diterima', $valid(RelaxplanEntity::EventReminder, $ev + ['starts_at' => null, 'repeat_rule' => null, 'reminder_offsets' => null]));
$p158check('judul kosong ditolak', ! $valid(RelaxplanEntity::EventReminder, ['starts_on' => '2026-12-24']));
$p158check('judul lebih dari batas ditolak', ! $valid(RelaxplanEntity::EventReminder, ['title' => str_repeat('a', $titleMax + 1), 'starts_on' => '2026-12-24']));
$p158check('catatan lebih dari batas ditolak', ! $valid(RelaxplanEntity::EventReminder, $ev + ['note' => str_repeat('a', $descMax + 1)]));
$p158check('tanggal salah format ditolak', ! $valid(RelaxplanEntity::EventReminder, ['title' => 'x', 'starts_on' => '24-12-2026']));
$p158check('jam tidak valid ditolak', ! $valid(RelaxplanEntity::EventReminder, $ev + ['starts_at' => '25:00']));
$p158check('selisih pengingat salah format ditolak', ! $valid(RelaxplanEntity::EventReminder, $ev + ['reminder_offsets' => 'abc']));
$p158check('repeat_rule bukan JSON ditolak', ! $valid(RelaxplanEntity::EventReminder, $ev + ['repeat_rule' => 'tiap minggu']));
$p158check('repeat_rule JSON angka ditolak', ! $valid(RelaxplanEntity::EventReminder, $ev + ['repeat_rule' => '123']));
$p158check('repeat_rule JSON daftar ditolak', ! $valid(RelaxplanEntity::EventReminder, $ev + ['repeat_rule' => '[1,2]']));
$p158check('repeat_rule lebih dari 255 karakter ditolak', ! $valid(RelaxplanEntity::EventReminder, $ev + ['repeat_rule' => '{"x":"'.str_repeat('a', 260).'"}']));
$p158check('task: repeat_rule JSON objek diterima', $valid(RelaxplanEntity::Task, ['title' => 'Laporan mingguan', 'repeat_rule' => $rule]));
$p158check('task: tanpa repeat_rule tetap diterima (klien lama)', $valid(RelaxplanEntity::Task, ['title' => 'Laporan mingguan']));
$p158check('task: repeat_rule bukan JSON ditolak', ! $valid(RelaxplanEntity::Task, ['title' => 'Laporan mingguan', 'repeat_rule' => 'tiap minggu']));

$a = User::factory()->create(['email' => 'p158chk-a@example.test']);
$b = User::factory()->create(['email' => 'p158chk-b@example.test']);
$id = fn (): string => (string) Str::uuid();
$mut = fn (string $entity, string $rowId, string $op, array $data = []): array => ['mutation_id' => $id(), 'entity' => $entity, 'id' => $rowId, 'op' => $op, 'data' => $data];
$apply = fn (User $u, array $m): array => app(ApplySyncMutations::class)->handle($u, [$m])[0];

// 3. Push
echo "\n== push (ApplySyncMutations) ==\n";
$eid = $id();
$r = $apply($a, $mut('event_reminder', $eid, 'upsert', $ev + ['starts_at' => '14:30', 'note' => 'Bawa laptop', 'reminder_offsets' => '30,0', 'repeat_rule' => $rule]));
$p158check('upsert acara baru: applied', $r['status'] === 'applied');
$row = DB::table('relaxplan_event_reminders')->where('id', $eid)->first();
$p158check('baris tersimpan milik A dengan jam 14:30:00 dan aturan utuh', $row !== null && (int) $row->user_id === $a->id && $row->starts_at === '14:30:00' && $row->repeat_rule === $rule && $row->reminder_offsets === '30,0');
$r = $apply($a, $mut('event_reminder', $eid, 'upsert', ['title' => 'Rapat BEM (pindah)', 'starts_on' => '2026-12-24']));
$row = DB::table('relaxplan_event_reminders')->where('id', $eid)->first();
$p158check('ubah judul: applied, kolom yang tidak dikirim tidak berubah', $r['status'] === 'applied' && $row->title === 'Rapat BEM (pindah)' && $row->repeat_rule === $rule && $row->starts_at === '14:30:00');
$r = $apply($a, $mut('event_reminder', $id(), 'upsert', ['starts_on' => '2026-12-24']));
$p158check('upsert tanpa judul: rejected (validation_failed)', $r['status'] === 'rejected' && ($r['error']['code'] ?? '') === 'validation_failed');
$r = $apply($a, $mut('event_reminder', $id(), 'upsert', $ev + ['repeat_rule' => 'bukan json']));
$p158check('upsert dengan repeat_rule bukan JSON: rejected', $r['status'] === 'rejected');
$tid = $id();
$r = $apply($a, $mut('task', $tid, 'upsert', ['title' => 'Laporan mingguan', 'repeat_rule' => $rule]));
$p158check('upsert tugas dengan repeat_rule: applied dan tersimpan', $r['status'] === 'applied' && DB::table('relaxplan_tasks')->where('id', $tid)->value('repeat_rule') === $rule);
$r = $apply($a, $mut('task', $tid, 'upsert', ['title' => 'Laporan mingguan (ubah)']));
$p158check('ubah tugas tanpa mengirim repeat_rule: aturan tidak berubah', $r['status'] === 'applied' && DB::table('relaxplan_tasks')->where('id', $tid)->value('repeat_rule') === $rule);
$r = $apply($a, $mut('event_reminder', $eid, 'delete'));
$row = DB::table('relaxplan_event_reminders')->where('id', $eid)->first();
$p158check('hapus acara: applied dan menjadi tombstone', $r['status'] === 'applied' && $row !== null && $row->deleted_at !== null);

// 4. Pull
echo "\n== pull ==\n";
$now = now('UTC');
$old = $now->copy()->subDays(120)->format('Y-m-d H:i:s.u');
$fresh = $now->copy()->subDays(10)->format('Y-m-d H:i:s.u');
$seed = function (User $u) use ($old, $fresh, $id): array {
    $ids = ['live' => $id(), 'tombOld' => $id(), 'tombFresh' => $id()];
    $row = fn (string $key, ?string $deletedAt, string $created): array => [
        'id' => $ids[$key], 'user_id' => $u->id, 'title' => 'Acara uji', 'note' => null, 'starts_on' => '2026-12-30', 'starts_at' => '09:00:00',
        'reminder_offsets' => null, 'repeat_rule' => null, 'created_at' => $created, 'updated_at' => $created, 'deleted_at' => $deletedAt,
    ];

    foreach ([$row('live', null, $fresh), $row('tombOld', $old, $old), $row('tombFresh', $fresh, $fresh)] as $r) {
        DB::table('relaxplan_event_reminders')->insert($r);
    }

    return $ids;
};
$ia = $seed($a);
$ib = $seed($b);

$pull = app(PullSyncChanges::class)->handle($a, null, 500);
$items = array_values(array_filter($pull['changes'], static fn (array $c): bool => $c['entity'] === 'event_reminder'));
$ids = array_column($items, 'id');
$p158check('pull memuat acara hidup dan tombstone 10 hari milik A', in_array($ia['live'], $ids, true) && in_array($ia['tombFresh'], $ids, true));
$p158check('pull tidak memuat acara milik B', ! in_array($ib['live'], $ids, true));
$live = array_values(array_filter($items, static fn (array $c): bool => $c['id'] === $ia['live']))[0] ?? null;
$p158check('pull: data memuat title, starts_on, starts_at (09:00), repeat_rule null', $live !== null && ! $live['deleted'] && $live['data']['title'] === 'Acara uji' && $live['data']['starts_on'] === '2026-12-30' && $live['data']['starts_at'] === '09:00' && array_key_exists('repeat_rule', $live['data']) && $live['data']['repeat_rule'] === null);

// 5. Prune
echo "\n== relaxplan:prune-tombstones ==\n";
Artisan::call('relaxplan:prune-tombstones');
echo Artisan::output();
$has = fn (string $key): bool => DB::table('relaxplan_event_reminders')->where('id', $key)->exists();
$p158check('tombstone 120 hari dibuang (A dan B)', ! $has($ia['tombOld']) && ! $has($ib['tombOld']));
$p158check('tombstone 10 hari dan baris hidup tetap (A dan B)', $has($ia['tombFresh']) && $has($ia['live']) && $has($ib['tombFresh']) && $has($ib['live']));
Artisan::call('relaxplan:prune-tombstones');
$p158check('dijalankan ulang: tidak ada yang dibuang (idempoten)', str_contains(Artisan::output(), 'Baris dibuang: 0.'));

// 6. Hapus akun A: acara A hilang, acara B utuh
echo "\n== hapus akun (DeleteUserAccount) ==\n";
$countFor = fn (int $userId): int => DB::table('relaxplan_event_reminders')->where('user_id', $userId)->count();
$beforeB = $countFor($b->id);
$p158check('sebelum hapus: A punya acara', $countFor($a->id) > 0);

app(DeleteUserAccount::class)->handle($a->fresh(), 'password');

$p158check('sesudah hapus: nol acara milik A', $countFor($a->id) === 0);
$p158check('acara B tidak berubah', $countFor($b->id) === $beforeB && $beforeB > 0);

User::where('email', 'like', 'p158chk-%@example.test')->get()->each(function (User $u): void {
    $u->tokens()->delete();
    User::whereKey($u->id)->delete();
});

echo "\n".($p158fail === 0 ? 'SEMUA PASS' : "ADA YANG FAIL ({$p158fail})")."\n";
