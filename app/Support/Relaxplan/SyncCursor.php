<?php

declare(strict_types=1);

namespace App\Support\Relaxplan;

use Carbon\CarbonImmutable;

/**
 * Kursor buram: `updated_at` dan `id` perubahan terakhir. Tidak rahasia dan tidak ditandatangani karena setiap
 * pull tetap dibatasi ke pemilik token.
 */
final class SyncCursor
{
    public function __construct(
        public readonly CarbonImmutable $updatedAt,
        public readonly string $id,
    ) {}

    public function encode(): string
    {
        $json = json_encode(
            ['u' => SyncTime::toIso($this->updatedAt), 'i' => $this->id],
            JSON_THROW_ON_ERROR,
        );

        return rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
    }

    /** Null bila bukan kursor yang dibuat `encode()`. */
    public static function decode(string $value): ?self
    {
        $raw = base64_decode(strtr($value, '-_', '+/'), true);

        if ($raw === false) {
            return null;
        }

        $data = json_decode($raw, true);

        if (! is_array($data) || ! is_string($data['u'] ?? null) || ! is_string($data['i'] ?? null)) {
            return null;
        }

        if ($data['i'] === '' || strlen($data['i']) > 36) {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{6}Z$/', $data['u']) !== 1) {
            return null;
        }

        try {
            return new self(SyncTime::fromDb($data['u']), $data['i']);
        } catch (\Throwable) {
            return null;
        }
    }
}
