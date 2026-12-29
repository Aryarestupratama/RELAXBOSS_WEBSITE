<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Account\DeleteUserAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\DeleteAccountRequest;
use Illuminate\Http\Response;

/**
 * Menghapus akun dan seluruh data serta token setelah konfirmasi kata sandi. Aturannya sama dengan web; galat
 * dikembalikan sebagai 422 `validation_failed`. Balasan 204.
 */
final class DeleteAccountController extends Controller
{
    public function __invoke(DeleteAccountRequest $request, DeleteUserAccount $deleteAccount): Response
    {
        $deleteAccount->handle($request->user(), (string) $request->validated('password'));

        return response()->noContent();
    }
}
