<?php

declare(strict_types=1);

namespace App\Actions\Relaxplan;

use App\Models\User;

/**
 * API-P010: catat consent AI Relaxplan versi terbaru (FR-P002, ADR-P16). Idempoten: bila consent versi terbaru
 * sudah ada, waktu aslinya dipertahankan. Tidak menyentuh kolom consent RelaxMate. Kolom consent tidak ada di
 * `$fillable`, jadi diisi eksplisit lewat `forceFill`.
 */
final class GrantRelaxplanAiConsent
{
    public function handle(User $user): void
    {
        if ($user->hasRelaxplanAiConsent()) {
            return;
        }

        $user->forceFill([
            'relaxplan_ai_consent_at' => now()->utc(),
            'relaxplan_ai_consent_version' => (int) config('relaxboss.relaxplan_ai_consent_version'),
        ])->save();
    }
}
