<?php

declare(strict_types=1);

namespace App\Support\Relaxplan;

use Illuminate\Http\UploadedFile;
use ZipArchive;

/**
 * Menentukan tipe lampiran dari ISI berkas (finfo), bukan dari ekstensi atau tipe kiriman klien. Daftar putih ada
 * di `relaxboss.relaxplan.attachment_mimes`. Berkas Office (xlsx, docx) adalah arsip ZIP: sering terdeteksi sebagai
 * `application/zip`, jadi diterima hanya bila ekstensinya cocok dan isinya memuat bagian wajib formatnya
 * (`[Content_Types].xml` dan `xl/workbook.xml` atau `word/document.xml`). Tidak ada yang diekstrak.
 */
final class AttachmentType
{
    private const XLSX = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    private const DOCX = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    /** Tipe yang boleh dilaporkan finfo untuk arsip Office. */
    private const ZIP_LIKE = ['application/zip', 'application/x-zip-compressed', 'application/octet-stream'];

    /** @return string|null tipe baku yang disimpan, atau null bila tidak diizinkan */
    public static function detect(UploadedFile $file): ?string
    {
        $allowed = (array) config('relaxboss.relaxplan.attachment_mimes');
        $detected = (string) $file->getMimeType();
        $extension = strtolower($file->getClientOriginalExtension());

        $mime = match (true) {
            in_array($detected, [self::XLSX, self::DOCX], true) => $detected,
            in_array($detected, self::ZIP_LIKE, true) && $extension === 'xlsx' => self::XLSX,
            in_array($detected, self::ZIP_LIKE, true) && $extension === 'docx' => self::DOCX,
            default => $detected,
        };

        if (! in_array($mime, $allowed, true)) {
            return null;
        }

        if (in_array($mime, [self::XLSX, self::DOCX], true) && ! self::isOffice($file, $mime)) {
            return null;
        }

        return $mime;
    }

    private static function isOffice(UploadedFile $file, string $mime): bool
    {
        if (! class_exists(ZipArchive::class)) {
            return false;
        }

        $zip = new ZipArchive;

        if ($zip->open($file->getRealPath()) !== true) {
            return false;
        }

        $main = $mime === self::XLSX ? 'xl/workbook.xml' : 'word/document.xml';
        $valid = $zip->locateName('[Content_Types].xml') !== false && $zip->locateName($main) !== false;
        $zip->close();

        return $valid;
    }
}
