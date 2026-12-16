<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Chat\CrisisContactList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API-M007. Publik (tanpa token): dibaca aplikasi saat dibuka. Hanya konfigurasi, tanpa data pengguna.
 * Klien memeriksa `min_app_version` dengan gagal-terbuka (ADR-M13). `limits.mood_note_max_chars` memberi batas panjang
 * catatan buku harian ke klien; server tetap yang memvalidasi.
 *
 * `min_app_version` dipilih menurut header `X-App-Id` (TASK-P017). Berbeda dari rute penerbit token, ID tak dikenal
 * tidak ditolak: pemeriksaan versi harus selalu terjawab, jadi dipakai nilai aplikasi bawaan.
 */
final class ConfigController extends Controller
{
    public function __invoke(Request $request, CrisisContactList $contacts): JsonResponse
    {
        return response()->json(['data' => [
            'min_app_version' => $this->minAppVersion($request),
            'crisis_contacts_version' => $contacts->version(),
            'features' => [
                'overlay' => (bool) config('relaxboss.mobile.features.overlay'),
            ],
            // Batas yang ikut menentukan isian di klien (TASK-055): klien tidak menggandakan angkanya (RULE-M026).
            'limits' => [
                'mood_note_max_chars' => (int) config('relaxboss.limits.mood_note_max_chars'),
                // Relaxplan (TASK-P014). Dikirim ke semua klien (publik, hanya angka); klien memakai nilai ini dan
                // menyimpan konstanta sendiri hanya sebagai cadangan (RULE-P026).
                'relaxplan' => [
                    'title_max_chars' => (int) config('relaxboss.relaxplan.title_max_chars'),
                    'description_max_chars' => (int) config('relaxboss.relaxplan.description_max_chars'),
                    'subtasks_max' => (int) config('relaxboss.relaxplan.subtasks_max'),
                    'split_max_days' => (int) config('relaxboss.relaxplan.split_max_days'),
                    'split_note_max_chars' => (int) config('relaxboss.relaxplan.split_note_max_chars'),
                    'split_per_day' => (int) config('relaxboss.relaxplan.split_per_day'),
                    // Lampiran (TASK-P099).
                    'attachment_max_bytes' => (int) config('relaxboss.relaxplan.attachment_max_bytes'),
                    'attachments_per_item' => (int) config('relaxboss.relaxplan.attachments_per_item'),
                    'attachments_quota_bytes' => (int) config('relaxboss.relaxplan.attachments_quota_bytes'),
                    'links_per_item' => (int) config('relaxboss.relaxplan.links_per_item'),
                    'link_url_max_chars' => (int) config('relaxboss.relaxplan.link_url_max_chars'),
                    'link_description_max_chars' => (int) config('relaxboss.relaxplan.link_description_max_chars'),
                ],
            ],
        ]]);
    }

    private function minAppVersion(Request $request): string
    {
        $apps = (array) config('relaxboss.mobile.apps');
        $app = strtolower(trim((string) $request->header('X-App-Id', '')));

        if (! array_key_exists($app, $apps)) {
            $app = (string) config('relaxboss.mobile.default_app');
        }

        return (string) $apps[$app]['min_app_version'];
    }
}
