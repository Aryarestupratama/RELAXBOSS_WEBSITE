<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\ApiError;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menahan fitur AI Relaxplan (`POST /relaxplan/split`, API-P003) sampai pengguna menyetujui consent AI Relaxplan
 * versi terbaru (FR-P002, ADR-P16, TASK-P022). Menggantikan penahan sementara `ai.consent` milik RelaxMate (OQ-P31).
 * Hanya dipasang pada aksi AI; sinkron dan rute lain tidak memintanya (ADR-P12). Hanya API: selalu JSON.
 */
final class EnsureRelaxplanAiConsent
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->hasRelaxplanAiConsent()) {
            return $next($request);
        }

        return ApiError::response(
            'consent_required',
            'Kamu perlu menyetujui penggunaan AI untuk Bagi dengan AI terlebih dulu.',
            403,
        );
    }
}
