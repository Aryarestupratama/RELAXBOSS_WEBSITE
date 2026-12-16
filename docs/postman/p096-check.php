<?php

// TASK-P096: pemeriksaan manual jam blok `TaskSplitPlanner::block` (murni, tanpa database dan tanpa AI). Dijalankan di tinker:
//   php artisan tinker
//   include 'docs/postman/p096-check.php';
// Mencetak PASS atau FAIL dan ringkasan di akhir. Pemeriksaan end-to-end lewat Postman: kirim `preferred_period` ke
// `POST /relaxplan/split` dan periksa `items[].start_time` dan `end_time`.

use App\Services\Relaxplan\TaskSplitPlanner;

$p096fail = 0;
$p096planner = new TaskSplitPlanner;
$p096cases = [
    ['morning', 60, '08:00', '09:00'],
    ['morning', 240, '08:00', '12:00'],
    ['morning', 300, '07:00', '12:00'],
    ['noon', 120, '13:00', '15:00'],
    ['noon', 180, '12:00', '15:00'],
    ['afternoon', 90, '16:00', '17:30'],
    ['afternoon', 180, '15:00', '18:00'],
    ['evening', 120, '19:00', '21:00'],
    ['evening', 180, '18:00', '21:00'],
    ['morning', 800, '00:00', '13:20'],
    ['morning', 1440, '00:00', '23:59'],
];

foreach ($p096cases as [$period, $minutes, $start, $end]) {
    $got = $p096planner->block($minutes, $period);
    $ok = $got['start_time'] === $start && $got['end_time'] === $end;
    echo ($ok ? 'PASS ' : 'FAIL ')."{$period} {$minutes} menit => {$got['start_time']}-{$got['end_time']}\n";
    $p096fail += $ok ? 0 : 1;
}

try {
    $p096planner->block(60, 'midnight');
    echo "FAIL periode tidak dikenal harus melempar galat\n";
    $p096fail++;
} catch (InvalidArgumentException) {
    echo "PASS periode tidak dikenal ditolak\n";
}

echo $p096fail === 0 ? "SEMUA PASS\n" : "{$p096fail} FAIL\n";
