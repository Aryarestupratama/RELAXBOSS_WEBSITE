<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Chat\CrisisContactList;
use Illuminate\Http\JsonResponse;

/** Kontak bantuan untuk disimpan di perangkat. `phone` dikirim apa adanya. */
final class CrisisContactsController extends Controller
{
    public function __invoke(CrisisContactList $contacts): JsonResponse
    {
        return response()->json(['data' => [
            'version' => $contacts->version(),
            'contacts' => $contacts->all(),
        ]]);
    }
}
