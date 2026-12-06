<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\ApiError;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menentukan aplikasi mobile pemanggil dari header `X-App-Id` (ADR-P02) untuk rute yang menerbitkan token.
 * Tanpa header = aplikasi bawaan (RelaxMate lama tidak mengirimnya). Nilai tak dikenal ditolak 422 sebelum
 * akun dibuat atau token diterbitkan.
 */
final class ResolveMobileApp
{
    public const ATTRIBUTE = 'mobile_app';

    public function handle(Request $request, Closure $next): Response
    {
        $raw = trim((string) $request->header('X-App-Id', ''));
        $app = $raw === '' ? (string) config('relaxboss.mobile.default_app') : strtolower($raw);

        if (! array_key_exists($app, (array) config('relaxboss.mobile.apps'))) {
            return ApiError::response(
                'validation_failed',
                'Aplikasi tidak dikenali. Perbarui aplikasimu, ya.',
                422,
            );
        }

        $request->attributes->set(self::ATTRIBUTE, $app);

        return $next($request);
    }
}
