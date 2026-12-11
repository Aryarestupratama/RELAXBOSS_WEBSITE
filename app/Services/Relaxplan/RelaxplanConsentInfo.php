<?php

declare(strict_types=1);

namespace App\Services\Relaxplan;

use App\Models\User;

/**
 * Sumber tunggal teks dan versi consent AI Relaxplan (ADR-P16, TASK-P022). Teks ada di `config/relaxboss.php`
 * bagian `relaxplan_consent`; versinya `relaxplan_ai_consent_version`. Terpisah dari `ConsentInfo` milik RelaxMate:
 * tanpa pilihan pelatihan (OQ-P13), karena data Relaxplan tidak diekspor untuk pelatihan.
 */
final class RelaxplanConsentInfo
{
    /**
     * @return array{title: string, text: string, version: int}
     */
    public function document(): array
    {
        $texts = (array) config('relaxboss.relaxplan_consent');

        return [
            'title' => (string) ($texts['title'] ?? ''),
            'text' => (string) ($texts['text'] ?? ''),
            'version' => $this->requiredVersion(),
        ];
    }

    public function requiredVersion(): int
    {
        return (int) config('relaxboss.relaxplan_ai_consent_version');
    }

    /**
     * Status consent milik pengguna sendiri.
     *
     * @return array{granted: bool, accepted_version: ?int, required_version: int}
     */
    public function state(User $user): array
    {
        return [
            'granted' => $user->hasRelaxplanAiConsent(),
            'accepted_version' => $user->relaxplan_ai_consent_at !== null ? $user->relaxplan_ai_consent_version : null,
            'required_version' => $this->requiredVersion(),
        ];
    }
}
