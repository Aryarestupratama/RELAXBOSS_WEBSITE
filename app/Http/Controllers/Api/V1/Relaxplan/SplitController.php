<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Relaxplan;

use App\Actions\Relaxplan\SplitTask;
use App\Exceptions\SplitQuotaExceededException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Relaxplan\SplitTaskRequest;
use App\Services\Relaxplan\SplitQuota;
use App\Support\ApiError;
use Illuminate\Http\JsonResponse;

/**
 * API-P003: usulan pembagian tugas per hari (Architecture-P bagian 5.2 dan 6.2). Hanya menghitung dan menyusun teks;
 * tidak membuat tugas dan tidak menyimpan isi permintaan (RULE-P081, P083). Hasil diterapkan klien lewat sinkron.
 * Kuota harian ditolak 429 `daily_limit`; batas per menit dijawab limiter `relaxplan-split` dengan kode `busy`.
 */
final class SplitController extends Controller
{
    public function __invoke(SplitTaskRequest $request, SplitTask $action, SplitQuota $quota): JsonResponse
    {
        /** @var array{title: string, category_id?: string|null, start_date: string, deadline: string, minutes_per_day: int, skip_weekdays?: list<int>|null, estimate_minutes?: int|null, note?: string|null, preferred_period?: string|null} $input */
        $input = $request->validated();

        try {
            $data = $action->handle($request->user(), $input);
        } catch (SplitQuotaExceededException $e) {
            return ApiError::response(
                'daily_limit',
                "Jatah Bagi dengan AI hari ini ({$e->limit} kali) sudah habis. Kamu masih bisa mengatur jadwalnya sendiri, atau coba lagi besok.",
                429,
                ['Retry-After' => $quota->secondsUntilReset()],
            );
        }

        return response()->json(['data' => $data]);
    }
}
