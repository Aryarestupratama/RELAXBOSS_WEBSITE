<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use InvalidArgumentException;
use Laravel\Sanctum\NewAccessToken;

/**
 * Menerbitkan token Sanctum untuk aplikasi mobile (Architecture-M bagian 7, ADR-P02).
 * Nama dan kemampuan token mengikuti aplikasi (`relaxboss.mobile.apps`). Satu token per perangkat dengan nama
 * yang sama: token lama bernama sama dicabut agar tidak menumpuk. Karena nama berbeda per aplikasi, masuk di
 * satu aplikasi tidak mengeluarkan pengguna dari aplikasi lain. Token mentah hanya ada di hasil ini; di
 * database hanya hash-nya (RULE-040).
 */
final class IssueMobileToken
{
    /** @param  string|null  $app  Kunci aplikasi (`relaxmate`, `relaxplan`); null = aplikasi bawaan. */
    public function handle(User $user, ?string $app = null): NewAccessToken
    {
        $app ??= (string) config('relaxboss.mobile.default_app');
        $profile = config("relaxboss.mobile.apps.{$app}");

        if (! is_array($profile)) {
            throw new InvalidArgumentException('Aplikasi mobile tidak dikenal.');
        }

        $name = (string) $profile['token_name'];

        $user->tokens()->where('name', $name)->delete();

        return $user->createToken(
            $name,
            (array) $profile['token_abilities'],
            now()->addDays((int) config('relaxboss.mobile.token_expiration_days')),
        );
    }
}
