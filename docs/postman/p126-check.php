<?php

// TASK-P126: pemeriksaan manual estimasi pada `/relaxplan/split` (FR-P012a): kekurangan estimasi, validasi `estimate_minutes`,
// dan payload AI. Tanpa database dan tanpa AI. Dijalankan di tinker:
//   php artisan tinker
//   include 'docs/postman/p126-check.php';
// Mencetak PASS atau FAIL dan ringkasan di akhir. End-to-end lewat Postman: kirim `estimate_minutes` ke
// `POST /relaxplan/split` dan periksa `data.estimate_shortfall_minutes`.

use App\Http\Requests\Api\V1\Relaxplan\SplitTaskRequest;
use App\Services\Relaxplan\TaskSplitPlanner;
use App\Services\Relaxplan\TaskSplitTextWriter;
use Illuminate\Support\Facades\Validator;

$p126fail = 0;
$p126check = static function (string $label, bool $ok) use (&$p126fail): void {
    echo ($ok ? 'PASS ' : 'FAIL ').$label."\n";
    $p126fail += $ok ? 0 : 1;
};

// 1. Kekurangan: 5 hari x 45 menit = 225 menit.
$p126days = array_fill(0, 5, ['minutes' => 45]);
$p126check('estimasi kosong => null', TaskSplitPlanner::estimateShortfall(null, $p126days) === null);
$p126check('estimasi 225 (pas) => null', TaskSplitPlanner::estimateShortfall(225, $p126days) === null);
$p126check('estimasi 100 (lebih kecil) => null', TaskSplitPlanner::estimateShortfall(100, $p126days) === null);
$p126check('estimasi 226 => 1', TaskSplitPlanner::estimateShortfall(226, $p126days) === 1);
$p126check('estimasi 600 => 375', TaskSplitPlanner::estimateShortfall(600, $p126days) === 375);
$p126check('tanpa hari => selisih penuh', TaskSplitPlanner::estimateShortfall(60, []) === 60);

// 2. Validasi bentuk `estimate_minutes` (1..1440, bilangan bulat, boleh null atau tidak dikirim).
$p126base = ['title' => 'Laporan', 'start_date' => '2026-12-20', 'deadline' => '2026-12-27', 'minutes_per_day' => 45];
$p126rules = (new SplitTaskRequest)->rules();

foreach ([[null, true], [1, true], [1440, true], ['300', true], [0, false], [1441, false], [-5, false], [12.5, false], ['abc', false]] as [$value, $valid]) {
    $passes = Validator::make($p126base + ['estimate_minutes' => $value], $p126rules)->passes();
    $p126check('estimate_minutes '.var_export($value, true).($valid ? ' sah' : ' ditolak'), $passes === $valid);
}

$p126check('tanpa estimate_minutes sah', Validator::make($p126base, $p126rules)->passes());

// 3. Payload AI: `estimasi_total_menit` ikut sebagai data (null bila kosong); tidak ada bidang lain yang ditambah.
$p126writer = app(TaskSplitTextWriter::class);
$p126payload = new ReflectionMethod($p126writer, 'payload');

foreach ([180 => 180, 0 => null] as $label => $estimate) {
    $json = json_decode($p126payload->invoke($p126writer, 'Laporan', null, null, 45, [], ['2026-12-20'], $estimate), true);
    $p126check('payload estimasi_total_menit = '.var_export($estimate, true).' (kasus '.$label.')', array_key_exists('estimasi_total_menit', $json) && $json['estimasi_total_menit'] === $estimate);
}

echo $p126fail === 0 ? "SEMUA PASS\n" : "{$p126fail} FAIL\n";
