<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\ArticleCategory;
use Illuminate\Foundation\Http\FormRequest;

/** Parameter daftar artikel publik. Nilai tidak valid dinormalkan atau diabaikan, bukan ditolak. */
class PublicArticleIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    public function category(): ?ArticleCategory
    {
        $value = $this->query('kategori');

        return is_string($value) ? ArticleCategory::tryFrom($value) : null;
    }

    /** Kata kunci pencarian yang sudah dibersihkan; string kosong berarti tidak mencari. */
    public function searchTerm(): string
    {
        $value = $this->query('q');

        if (! is_string($value)) {
            return '';
        }

        // Karakter kontrol menjadi spasi, spasi berulang dipadatkan, lalu dipotong sesuai batas config.
        $clean = preg_replace('/[\p{C}\s]+/u', ' ', $value) ?? '';

        return mb_substr(trim($clean), 0, (int) config('relaxboss.limits.articles_search_max_chars'));
    }
}
