<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Relaxplan;

use App\Actions\Relaxplan\PullSyncChanges;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Relaxplan\PullSyncRequest;
use App\Support\ApiError;
use App\Support\Relaxplan\SyncCursor;
use App\Support\Relaxplan\SyncTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * API-P001: tarik perubahan Relaxplan milik pemilik token sejak kursor (Architecture-P bagian 5.1).
 * Tanpa kursor: tarik penuh, sekaligus menyemai kategori bawaan. Kursor lebih tua dari masa simpan tombstone
 * dijawab 410 `cursor_expired`. Isi tugas tidak masuk log (RULE-040).
 */
final class SyncPullController extends Controller
{
    public function __invoke(PullSyncRequest $request, PullSyncChanges $action): JsonResponse
    {
        $validated = $request->validated();
        $limit = (int) ($validated['limit'] ?? config('relaxboss.relaxplan.sync.pull_default_limit'));
        $cursor = null;

        if (! empty($validated['cursor'])) {
            $cursor = SyncCursor::decode((string) $validated['cursor']);

            if ($cursor === null) {
                throw ValidationException::withMessages(['cursor' => ['Penanda sinkron tidak valid.']]);
            }

            $oldest = SyncTime::now()->subDays((int) config('relaxboss.relaxplan.sync.tombstone_days'));

            if ($cursor->updatedAt->lessThan($oldest)) {
                return ApiError::response(
                    'cursor_expired',
                    'Datamu sudah lama tidak diperbarui. Aplikasi akan memuat ulang semuanya.',
                    410,
                );
            }
        }

        return response()->json(['data' => $action->handle($request->user(), $cursor, $limit)]);
    }
}
