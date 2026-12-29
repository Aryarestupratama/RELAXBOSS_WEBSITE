<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexMoodEntriesRequest;
use App\Services\Mood\MoodSeries;
use Illuminate\Http\JsonResponse;

/**
 * Deret mood 7 atau 30 hari untuk grafik di aplikasi mobile.
 * Hanya milik pemilik token. Catatan (`note`) tidak pernah dikirim.
 */
final class MoodEntryIndexController extends Controller
{
    public function __invoke(IndexMoodEntriesRequest $request, MoodSeries $series): JsonResponse
    {
        return response()->json(['data' => $series->forUser($request->user(), $request->days())]);
    }
}
