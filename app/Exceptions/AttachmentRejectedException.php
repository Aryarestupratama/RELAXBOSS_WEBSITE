<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Unggahan lampiran ditolak. Pesan Bahasa Indonesia aman ditampilkan; tidak memuat nama berkas
 * (isi pengguna). `$extra` ikut ke tingkat atas badan galat (mis. `quota`).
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
