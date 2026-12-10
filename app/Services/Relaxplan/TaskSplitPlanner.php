<?php

declare(strict_types=1);

namespace App\Services\Relaxplan;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Pembagian tugas per hari (API-P003, FR-P013, ADR-P04, ADR-P17): bagi rata per hari kerja, deterministik.
 *
 * Hari tersedia = hari di antara tanggal mulai dan tenggat (keduanya ikut) dikurangi hari yang dilewati
 * (nomor hari ISO: 1 = Senin sampai 7 = Minggu). Porsi tiap hari = 100 dibagi jumlah hari; sisa pembagian
 * diberikan satu poin per hari mulai dari hari-hari awal, sehingga jumlahnya selalu tepat 100. Menit tiap hari
 * sama dengan waktu per hari yang diisi pengguna. AI tidak ikut menghitung apa pun di sini (RULE-P080).
 *
 * Kelas murni: tanpa basis data, config, atau jam sistem. Tanggal mengambang (ADR-P05), jadi tanpa zona waktu.
 */
final class TaskSplitPlanner
{
    /** Kunci metode yang dikirim ke klien (`method`) dan disimpan di rencana (`method_key`); OQ-P1. */
    public const METHOD = 'even_spread';

    public const SKIP_REASON = 'skip_weekday';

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

    /** Jumlah hari kalender dari mulai sampai tenggat, keduanya ikut. */
    public static function calendarDays(DateTimeImmutable $start, DateTimeImmutable $deadline): int
    {
        return (int) $start->setTime(0, 0)->diff($deadline->setTime(0, 0))->format('%r%a') + 1;
    }
}
