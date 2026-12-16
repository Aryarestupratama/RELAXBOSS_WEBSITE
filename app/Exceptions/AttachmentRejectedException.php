<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Unggahan lampiran ditolak (API-P004). Pesan Bahasa Indonesia aman ditampilkan; tidak memuat nama berkas
 * (isi pengguna, RULE-040). `$extra` ikut ke tingkat atas badan galat (mis. `quota`).
 */
final class AttachmentRejectedException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $extra
     */
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status,
        public readonly array $extra = [],
    ) {
        parent::__construct($message);
    }
}
