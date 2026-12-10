<?php

declare(strict_types=1);

namespace App\Services\Relaxplan;

use App\Models\User;
use App\Support\Wib;
use Illuminate\Support\Facades\DB;

/**
 * Kuota harian Bagi dengan AI per pengguna (FR-P016, ADR-P14, OQ-P3): `relaxplan.split_per_day` permintaan per hari WIB,
 * terpisah dari kuota chat. Dihitung dari `relaxplan_split_requests` (ENT-P10), bukan dari klien.
 *
 * Yang dihitung hanya permintaan yang benar-benar memakai teks AI (`ai_text = true`), sama dengan Rekomendasi
 * Asesmen: permintaan yang jatuh ke teks cadangan tidak mengurangi jatah. Pemeriksaan dan pencatatan tidak
 * atomik; dua permintaan serentak dapat melewati batas satu kali, dibatasi limiter `relaxplan-split` (3/menit).
 */
final class SplitQuota
{
    public function limit(): int
    {
        return (int) config('relaxboss.relaxplan.split_per_day');
    }

    public function used(User $user): int
    {
        return DB::table('relaxplan_split_requests')
            ->where('user_id', $user->getKey())
            ->where('ai_text', true)
            ->where('created_at', '>=', Wib::startOfDay()->utc()->format('Y-m-d H:i:s.u'))
            ->count();
    }

    public function remaining(User $user): int
    {
        return max(0, $this->limit() - $this->used($user));
    }

    /** Detik sampai pergantian hari WIB (kuota reset 00.00 WIB), untuk `Retry-After`. */
    public function secondsUntilReset(): int
    {
        return max(1, (int) ceil(Wib::now()->diffInSeconds(Wib::startOfDay()->addDay(), true)));
    }
}
