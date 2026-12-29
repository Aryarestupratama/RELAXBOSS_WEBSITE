<?php

declare(strict_types=1);

namespace App\Support\Relaxplan;

use Carbon\CarbonImmutable;

/**
 * Format waktu sinkron: UTC dengan 6 digit pecahan. `updated_at` ditulis lewat query builder karena Eloquent
 * membuang pecahan detik yang menentukan urutan kursor.
 */
final class SyncTime
{
    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now('UTC');
    }

    /** Untuk disimpan atau dibandingkan di basis data; lebarnya tetap, jadi urutan teks = urutan waktu. */
    public static function toDb(CarbonImmutable $time): string
    {
        return $time->utc()->format('Y-m-d H:i:s.u');
    }

    /** Untuk JSON: `2026-12-06T09:30:01.123456Z`. */
    public static function toIso(CarbonImmutable $time): string
    {
        return $time->utc()->format('Y-m-d\TH:i:s.u\Z');
    }

    /** Untuk `server_time`: `2026-12-06T09:30:01Z`. */
    public static function toIsoSeconds(CarbonImmutable $time): string
    {
        return $time->utc()->format('Y-m-d\TH:i:s\Z');
    }

    /** Membaca nilai kolom (dengan atau tanpa pecahan detik) sebagai UTC. */
    public static function fromDb(string $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value, 'UTC')->utc();
    }
}
