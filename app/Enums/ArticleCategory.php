<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Kategori artikel edukasi. Daftar ini masih sementara; kolomnya berupa string, jadi perubahan tidak butuh
 * migration.
 */
enum ArticleCategory: string
{
    case Stress = 'stres';
    case Sleep = 'tidur';
    case Anxiety = 'kecemasan';
    case Burnout = 'burnout';

    public function label(): string
    {
        return match ($this) {
            self::Stress => 'Stres',
            self::Sleep => 'Tidur',
            self::Anxiety => 'Kecemasan',
            self::Burnout => 'Burnout',
        };
    }
}
