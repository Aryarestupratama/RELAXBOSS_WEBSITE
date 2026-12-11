<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Relaxplan;

use App\Http\Controllers\Controller;
use App\Services\Relaxplan\RelaxplanConsentInfo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API-P010 (baca): teks dan versi consent AI Relaxplan terbaru dari config, plus status pengguna.
 * Teks dan versi dari server (FR-P002); klien tidak menggandakannya.
 */
final class ConsentShowController extends Controller
{
    public function __invoke(Request $request, RelaxplanConsentInfo $consent): JsonResponse
    {
        return response()->json(['data' => [
            'ai' => $consent->document(),
            'state' => $consent->state($request->user()),
        ]]);
    }
}
