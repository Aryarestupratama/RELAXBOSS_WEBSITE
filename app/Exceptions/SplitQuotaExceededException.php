<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Kuota harian Bagi dengan AI habis (API-P003, 429 `daily_limit`). Hanya angka batas; tanpa isi permintaan.
 */
final class SplitQuotaExceededException extends RuntimeException
{
    public function __construct(public readonly int $limit)
    {
        parent::__construct("Kuota Bagi dengan AI hari ini habis ({$limit}).");
    }
}
