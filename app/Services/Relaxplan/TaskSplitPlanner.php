<?php

declare(strict_types=1);

namespace App\Services\Relaxplan;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Pembagian tugas per hari: bagi rata per hari kerja, deterministik.
 *
 * Hari tersedia = hari di antara tanggal mulai dan tenggat (keduanya ikut) dikurangi hari yang dilewati
 * (nomor hari ISO: 1 = Senin sampai 7 = Minggu). Porsi tiap hari = 100 dibagi jumlah hari; sisa pembagian
 * diberikan satu poin per hari mulai dari hari-hari awal, sehingga jumlahnya selalu tepat 100. Menit tiap hari
 * sama dengan waktu per hari yang diisi pengguna. AI tidak ikut menghitung apa pun di sini.
 *
 * Kelas murni: tanpa basis data, config, atau jam sistem. Tanggal mengambang, jadi tanpa zona waktu.
 */
final class TaskSplitPlanner
{
    /** Kunci metode yang dikirim ke klien (`method`) dan disimpan di rencana (`method_key`). */
    public const METHOD = 'even_spread';

    public const SKIP_REASON = 'skip_weekday';

    /**
     * Periode belajar favorit: jam mulai bawaan dan jendela [awal, akhir) dalam menit sejak 00.00. Kuncinya
     * dikirim klien sebagai `preferred_period`.
     *
     * @var array<string, array{start: int, window_start: int, window_end: int}>
     */
    public const PERIODS = [
        'morning' => ['start' => 480, 'window_start' => 360, 'window_end' => 720],
        'noon' => ['start' => 780, 'window_start' => 720, 'window_end' => 900],
        'afternoon' => ['start' => 960, 'window_start' => 900, 'window_end' => 1080],
        'evening' => ['start' => 1140, 'window_start' => 1080, 'window_end' => 1260],
    ];

    /**
     * @param  list<int>  $skipWeekdays  nomor hari ISO 1..7
     * @return array{
     *     days: list<array{date: string, portion_percent: int, minutes: int}>,
     *     skipped: list<array{date: string, reason: string}>
     * }
     */
    public function plan(DateTimeImmutable $start, DateTimeImmutable $deadline, int $minutesPerDay, array $skipWeekdays): array
    {
        $start = $start->setTime(0, 0);
        $deadline = $deadline->setTime(0, 0);

        if ($start > $deadline) {
            throw new InvalidArgumentException('Tanggal mulai setelah tenggat.');
        }

        $dates = [];
        $skipped = [];

        for ($day = $start; $day <= $deadline; $day = $day->modify('+1 day')) {
            if (in_array((int) $day->format('N'), $skipWeekdays, true)) {
                $skipped[] = ['date' => $day->format('Y-m-d'), 'reason' => self::SKIP_REASON];

                continue;
            }

            $dates[] = $day->format('Y-m-d');
        }

        $count = count($dates);
        $days = [];

        if ($count > 0) {
            $base = intdiv(100, $count);
            $extra = 100 % $count;

            foreach ($dates as $index => $date) {
                $days[] = [
                    'date' => $date,
                    'portion_percent' => $base + ($index < $extra ? 1 : 0),
                    'minutes' => $minutesPerDay,
                ];
            }
        }

        return ['days' => $days, 'skipped' => $skipped];
    }

    /**
     * Kekurangan estimasi: selisih menit bila total menit hasil pembagian lebih kecil dari
     * estimasi tugas; null bila estimasi kosong atau sudah tercukupi. Murni dan deterministik; tidak melibatkan AI.
     *
     * @param  list<array{minutes: int}>  $days
     */
    public static function estimateShortfall(?int $estimateMinutes, array $days): ?int
    {
        if ($estimateMinutes === null) {
            return null;
        }

        $total = array_sum(array_column($days, 'minutes'));

        return $estimateMinutes > $total ? $estimateMinutes - $total : null;
    }

    /** Jumlah hari kalender dari mulai sampai tenggat, keduanya ikut. */
    public static function calendarDays(DateTimeImmutable $start, DateTimeImmutable $deadline): int
    {
        return (int) $start->setTime(0, 0)->diff($deadline->setTime(0, 0))->format('%r%a') + 1;
    }

    /**
     * Jam blok tiap hari untuk satu periode. Blok mulai di jam mulai periode; bila tidak muat di
     * jendela, digeser lebih awal agar selesai tepat di batas jendela. Blok yang lebih panjang dari jam sebelum batas
     * jendela dimulai pukul 00.00. Blok tidak melewati tengah malam (paling akhir 23.59). Jam tidur ditangani klien;
     * server tidak menerimanya. Murni dan deterministik.
     *
     * @param  string  $period  kunci di `PERIODS`
     * @return array{start_time: string, end_time: string} format `HH:MM`
     */
    public function block(int $minutes, string $period): array
    {
        if (! isset(self::PERIODS[$period])) {
            throw new InvalidArgumentException('Periode tidak dikenal.');
        }

        $window = self::PERIODS[$period];
        $start = $window['start'];
        $end = $start + $minutes;

        if ($end > $window['window_end']) {
            $end = $window['window_end'];
            $start = $end - $minutes;
        }

        if ($start < 0) {
            $start = 0;
            $end = $minutes;
        }

        $end = min($end, 1439);

        return ['start_time' => self::clock($start), 'end_time' => self::clock($end)];
    }

    private static function clock(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
