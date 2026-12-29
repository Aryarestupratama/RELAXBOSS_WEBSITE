<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Relaxplan;

use App\Actions\Relaxplan\GrantRelaxplanAiConsent;
use App\Http\Controllers\Controller;
use App\Services\Relaxplan\RelaxplanConsentInfo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Mencatat persetujuan consent AI Relaxplan versi terbaru. Idempoten. */
final class ConsentStoreController extends Controller
{
    public function __invoke(Request $request, GrantRelaxplanAiConsent $action, RelaxplanConsentInfo $consent): JsonResponse
    {
        $user = $request->user();

        $action->handle($user);

        return response()->json(['data' => ['consent' => $consent->state($user)]]);
    }
}
