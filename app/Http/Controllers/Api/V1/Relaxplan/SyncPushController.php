<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Relaxplan;

use App\Actions\Relaxplan\ApplySyncMutations;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Relaxplan\PushSyncRequest;
use App\Support\Relaxplan\SyncTime;
use Illuminate\Http\JsonResponse;

/**
 * API-P002: kirim antrean mutasi Relaxplan (Architecture-P bagian 5.1). Idempoten lewat `mutation_id`.
 * Hasil dikembalikan per mutasi (`applied`, `duplicate`, `rejected`). `device_id` hanya divalidasi: tidak ada
 * kolom perangkat di server (RULE-042). Isi tugas tidak masuk log (RULE-040).
 */
final class SyncPushController extends Controller
{
    public function __invoke(PushSyncRequest $request, ApplySyncMutations $action): JsonResponse
    {
        $validated = $request->validated();

        return response()->json(['data' => [
            'results' => $action->handle($request->user(), $validated['mutations']),
            'server_time' => SyncTime::toIsoSeconds(SyncTime::now()),
        ]]);
    }
}
