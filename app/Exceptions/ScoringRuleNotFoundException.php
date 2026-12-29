<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/** Tidak ada aturan skor yang mencakup skor subskala (ada celah rentang). Pesan hanya memuat ID dan nama subskala. */
final class ScoringRuleNotFoundException extends RuntimeException
{
    public static function forSubScale(int $assessmentId, string $subScale): self
    {
        return new self("Aturan skor tidak ditemukan: assessment_id={$assessmentId}, sub_scale={$subScale}.");
    }
}
