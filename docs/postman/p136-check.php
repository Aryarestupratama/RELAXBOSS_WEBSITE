<?php

// TASK-P136: pemeriksaan manual `settings.theme` (FR-P036 mobile): kolom di entitas sinkron `settings` dan di
// tabel, validasi enam tema, simpan (push), dan keluaran pull. Tanpa token. Jalankan setelah `php artisan migrate`,
// di tinker:
//   php artisan tinker
//   include 'docs/postman/p136-check.php';
// Mencetak PASS atau FAIL dan ringkasan di akhir.

use App\Actions\Relaxplan\ApplySyncMutations;
use App\Actions\Relaxplan\PullSyncChanges;
use App\Enums\RelaxplanEntity;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

$p136fail = 0;
$p136check = static function (string $label, bool $ok) use (&$p136fail): void {
    echo ($ok ? 'PASS ' : 'FAIL ').$label."\n";
    $p136fail += $ok ? 0 : 1;
};

// 1. Kolom ada di entitas (string) dan di tabel; entitas lain tidak ikut berubah.
$p136types = RelaxplanEntity::Settings->columns();
$p136check('settings.columns theme string', ($p136types['theme'] ?? null) === 'string');
$p136check('kolom tabel relaxplan_settings.theme ada', Schema::hasColumn('relaxplan_settings', 'theme'));
$p136check('entitas task tanpa theme', ! array_key_exists('theme', RelaxplanEntity::Task->columns()));

// 2. Validasi: hanya enam tema; boleh tidak dikirim.
$p136messages = RelaxplanEntity::messages();
$p136validate = static fn (array $data): array => Validator::make($data, RelaxplanEntity::Settings->rules($data), $p136messages)->errors()->toArray();

foreach (['lavender', 'ungu', 'mawar', 'mint', 'langit', 'persik'] as $p136value) {
    $p136check('theme '.$p136value.' sah', $p136validate(['theme' => $p136value]) === []);
}

foreach (['biru', 'Lavender', 'mint ', '', 7, [], null] as $p136value) {
    $p136check('theme '.json_encode($p136value).' ditolak', array_key_exists('theme', $p136validate(['theme' => $p136value])));
}

$p136check('tanpa theme sah', $p136validate([]) === []);

// 3. Simpan (push): nilai diteruskan apa adanya.
$p136store = new ReflectionMethod(ApplySyncMutations::class, 'toStorage');
$p136action = app(ApplySyncMutations::class);
$p136saved = $p136store->invoke($p136action, RelaxplanEntity::Settings, ['theme' => 'persik']);
$p136check('simpan persik => persik', ($p136saved['theme'] ?? null) === 'persik');

// 4. Pull: nilai teks kembali sebagai string.
$p136data = new ReflectionMethod(PullSyncChanges::class, 'data');
$p136pull = app(PullSyncChanges::class);
$p136row = (object) array_merge(array_fill_keys(array_keys($p136types), null), ['theme' => 'mint']);
$p136result = $p136data->invoke($p136pull, RelaxplanEntity::Settings, $p136row);
$p136check('pull mint => mint', ($p136result['theme'] ?? null) === 'mint');

// 5. Bawaan di tabel: baris baru tanpa theme mendapat lavender.
$p136default = collect(Schema::getColumns('relaxplan_settings'))->firstWhere('name', 'theme');
$p136check('bawaan kolom lavender', str_contains((string) ($p136default['default'] ?? ''), 'lavender'));

echo $p136fail === 0 ? "SEMUA PASS\n" : "{$p136fail} FAIL\n";
