<?php

declare(strict_types=1);

namespace App\Services\Relaxplan;

use App\Exceptions\AiUnavailableException;

/**
 * Membaca keluaran model untuk judul dan deskripsi tiap bagian (API-P003, Architecture 6.2).
 *
 * Bentuk yang diharapkan: `{"parts":[{"title":"...","description":"..."}, ...]}` atau daftar polos berisi
 * objek yang sama, dengan jumlah bagian TEPAT sama dengan jumlah hari (urutannya mengikuti hari). JSON boleh
 * dibungkus ```json atau diberi teks di sekitarnya. Jumlah salah, judul kosong, atau bentuk lain:
 * AiUnavailableException('invalid_response'), pemanggil jatuh ke teks cadangan (RULE-P080).
 * Judul dan deskripsi yang kepanjangan dipotong; karakter kontrol dibuang.
 */
final class TaskSplitTextParser
{
    /**
     * @return list<array{title: string, description: string}>
     *
     * @throws AiUnavailableException
     */
    public function parse(string $raw, int $expected, int $titleMax, int $descriptionMax): array
    {
        $parts = $this->decode(trim($raw));

        if ($parts === null || count($parts) !== $expected) {
            throw new AiUnavailableException('invalid_response');
        }

        $result = [];

        foreach ($parts as $part) {
            if (! is_array($part)) {
                throw new AiUnavailableException('invalid_response');
            }

            $title = $this->clean($part['title'] ?? null, $titleMax);

            if ($title === '') {
                throw new AiUnavailableException('invalid_response');
            }

            $result[] = [
                'title' => $title,
                'description' => $this->clean($part['description'] ?? null, $descriptionMax),
            ];
        }

        return $result;
    }

    /**
     * Teks cadangan bila AI gagal atau keluarannya tidak sah: "Bagian n dari N", deskripsi kosong.
     *
     * @return list<array{title: string, description: string}>
     */
    public static function fallback(int $count): array
    {
        $result = [];

        for ($n = 1; $n <= $count; $n++) {
            $result[] = ['title' => "Bagian {$n} dari {$count}", 'description' => ''];
        }

        return $result;
    }

    /**
     * @return list<mixed>|null
     */
    private function decode(string $text): ?array
    {
        $candidate = trim((string) preg_replace('/\A```(?:json)?\s*|\s*```\z/i', '', $text));

        foreach ([$candidate, $this->outer($candidate, '{', '}'), $this->outer($candidate, '[', ']')] as $json) {
            if ($json === null || $json === '') {
                continue;
            }

            $decoded = json_decode($json, true);

            if (! is_array($decoded)) {
                continue;
            }

            if (array_is_list($decoded)) {
                return $decoded;
            }

            if (isset($decoded['parts']) && is_array($decoded['parts']) && array_is_list($decoded['parts'])) {
                return $decoded['parts'];
            }
        }

        return null;
    }

    private function outer(string $text, string $open, string $close): ?string
    {
        $start = strpos($text, $open);
        $end = strrpos($text, $close);

        return $start !== false && $end !== false && $end > $start
            ? substr($text, $start, $end - $start + 1)
            : null;
    }

    private function clean(mixed $value, int $max): string
    {
        if (! is_string($value)) {
            return '';
        }

        $text = (string) preg_replace('/[^\P{C}\n]+/u', '', $value);

        return mb_substr(trim($text), 0, $max);
    }
}
