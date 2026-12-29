<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Relaxplan;

use App\Http\Controllers\Controller;
use App\Services\Relaxplan\RelaxplanConsentInfo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Teks, versi, dan status consent AI Relaxplan. Teks selalu dari server agar klien tidak menggandakannya. */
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
