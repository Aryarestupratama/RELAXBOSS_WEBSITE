<?php

// TASK-P130: pemeriksaan manual penilaian Eisenhower pada tugas (FR-P040a): kolom `is_important` dan `is_urgent`
// di entitas sinkron `task`, validasi, normalisasi simpan (push), dan keluaran pull. Tanpa database dan tanpa
// token. Jalankan setelah `php artisan migrate`, di tinker:
//   php artisan tinker
//   include 'docs/postman/p130-check.php';
// Mencetak PASS atau FAIL dan ringkasan di akhir. End-to-end lewat Postman: koleksi Relaxplan-P130.

use App\Actions\Relaxplan\ApplySyncMutations;
use App\Actions\Relaxplan\PullSyncChanges;
use App\Enums\RelaxplanEntity;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

$p130fail = 0;
$p130check = static function (string $label, bool $ok) use (&$p130fail): void {
    echo ($ok ? 'PASS ' : 'FAIL ').$label."\n";
    $p130fail += $ok ? 0 : 1;
};

// 1. Kolom ada di entitas (tipe bool) dan di tabel.
$p130types = RelaxplanEntity::Task->columns();
$p130check('task.columns is_important bool', ($p130types['is_important'] ?? null) === 'bool');
$p130check('task.columns is_urgent bool', ($p130types['is_urgent'] ?? null) === 'bool');
$p130check('kolom tabel relaxplan_tasks ada', Schema::hasColumns('relaxplan_tasks', ['is_important', 'is_urgent']));
$p130check('entitas lain tidak ikut berubah (subtask tanpa is_important)', ! array_key_exists('is_important', RelaxplanEntity::Subtask->columns()));

// 2. Validasi: boolean nullable, boleh tidak dikirim.
$p130messages = RelaxplanEntity::messages();
$p130validate = static fn (array $data): array => Validator::make($data, RelaxplanEntity::Task->rules($data), $p130messages)->errors()->toArray();
$p130base = ['title' => 'Laporan'];

foreach ([true, false, null, 1, 0, '1', '0'] as $p130value) {
    foreach (['is_important', 'is_urgent'] as $p130column) {
        $p130check($p130column.' '.var_export($p130value, true).' sah', $p130validate($p130base + [$p130column => $p130value]) === []);
    }
}

foreach (['abc', 2, -1, [], 'ya'] as $p130value) {
    foreach (['is_important', 'is_urgent'] as $p130column) {
        $p130errors = $p130validate($p130base + [$p130column => $p130value]);
        $p130check($p130column.' '.json_encode($p130value).' ditolak', array_key_exists($p130column, $p130errors));
    }
}

$p130check('tanpa is_important dan is_urgent sah', $p130validate($p130base) === []);
$p130check('pesan galat berbahasa Indonesia', ($p130validate($p130base + ['is_urgent' => 'abc'])['is_urgent'][0] ?? '') === 'Isian harus benar atau salah.');

// 3. Simpan (push): true -> 1, false -> 0, null tetap null (belum dinilai).
$p130store = new ReflectionMethod(ApplySyncMutations::class, 'toStorage');
$p130action = app(ApplySyncMutations::class);

foreach ([[true, 1], [false, 0], [null, null], ['1', 1], ['0', 0], [1, 1], [0, 0]] as [$p130in, $p130out]) {
    $p130saved = $p130store->invoke($p130action, RelaxplanEntity::Task, ['title' => 'T', 'is_important' => $p130in, 'is_urgent' => $p130in]);
    $p130check('simpan '.var_export($p130in, true).' => '.var_export($p130out, true), $p130saved['is_important'] === $p130out && $p130saved['is_urgent'] === $p130out);
}

// 4. Pull: 1 -> true, 0 -> false, null tetap null.
$p130data = new ReflectionMethod(PullSyncChanges::class, 'data');
$p130pull = app(PullSyncChanges::class);
$p130empty = array_fill_keys(array_keys($p130types), null);

foreach ([[1, true], [0, false], [null, null]] as [$p130in, $p130out]) {
    $p130row = (object) array_merge($p130empty, ['is_important' => $p130in, 'is_urgent' => $p130in]);
    $p130result = $p130data->invoke($p130pull, RelaxplanEntity::Task, $p130row);
    $p130check('pull '.var_export($p130in, true).' => '.var_export($p130out, true), $p130result['is_important'] === $p130out && $p130result['is_urgent'] === $p130out);
}

// 5. `settings.priority_method` (sudah ada sejak Fase 1): hanya level atau matrix.
$p130settings = static fn (mixed $value): array => Validator::make(['priority_method' => $value], RelaxplanEntity::Settings->rules(['priority_method' => $value]), $p130messages)->errors()->toArray();

foreach (['level', 'matrix'] as $p130value) {
    $p130check('priority_method '.$p130value.' sah', $p130settings($p130value) === []);
}

foreach (['eisenhower', 'LEVEL', 'matrix '] as $p130value) {
    $p130check('priority_method '.json_encode($p130value).' ditolak', array_key_exists('priority_method', $p130settings($p130value)));
}

echo $p130fail === 0 ? "SEMUA PASS\n" : "{$p130fail} FAIL\n";
