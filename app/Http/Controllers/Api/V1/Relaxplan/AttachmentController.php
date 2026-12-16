<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Relaxplan;

use App\Actions\Relaxplan\ManageAttachments;
use App\Exceptions\AttachmentRejectedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Relaxplan\StoreAttachmentRequest;
use App\Support\ApiError;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Lampiran berkas Relaxplan (API-P004 sampai API-P006, API-P011; TASK-P099). Hanya milik sendiri; berkas orang
 * lain dan yang sudah dihapus dijawab 404 yang sama (keberadaannya tidak bocor, RULE-P042). Tautan lampiran tidak
 * punya rute sendiri: ia entitas sinkron `link` (API-P001, API-P002).
 */
final class AttachmentController extends Controller
{
    /** API-P011: sisa kuota dan batas, untuk menentukan lebih awal apakah pengguna menyimpan berkas atau tautan. */
    public function quota(Request $request, ManageAttachments $attachments): JsonResponse
    {
        return response()->json(['data' => ['quota' => $attachments->quota($request->user())]]);
    }

    /** API-P004. 201 untuk lampiran baru, 200 untuk unggah ulang dengan ID yang sama. */
    public function store(StoreAttachmentRequest $request, ManageAttachments $attachments): JsonResponse
    {
        $file = $request->file('file');

        if ($file === null || ! $file->isValid()) {
            // PHP menolak sebelum sampai ke aplikasi (`upload_max_filesize`): sama dengan terlalu besar.
            $tooBig = $file !== null && in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);

            return $tooBig
                ? ApiError::response('file_too_large', 'Berkas terlalu besar.', 413)
                : ApiError::response('validation_failed', 'Berkasnya belum terkirim. Coba pilih lagi.', 422);
        }

        /** @var array{id: string, owner_type: string, owner_id: string} $input */
        $input = $request->validated();

        try {
            $result = $attachments->store($request->user(), $input['id'], $input['owner_type'], $input['owner_id'], $file);
        } catch (AttachmentRejectedException $e) {
            return ApiError::response($e->errorCode, $e->getMessage(), $e->status, [], $e->extra);
        }

        return response()->json(
            ['data' => ['attachment' => $result['attachment'], 'quota' => $result['quota']]],
            $result['created'] ? 201 : 200,
        );
    }

    /** API-P005: unduh berkas privat sebagai lampiran (tanpa membuka di peramban; tanpa tebakan tipe). */
    public function show(Request $request, string $attachment, ManageAttachments $attachments): StreamedResponse|JsonResponse
    {
        $row = $attachments->find($request->user(), $attachment);

        if ($row === null) {
            return ApiError::response('not_found', 'Lampiran tidak ditemukan.', 404);
        }

        return Storage::disk('local')->download((string) $row->storage_path, (string) $row->original_name, [
            'Content-Type' => (string) $row->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** API-P006: idempoten (yang tidak ada atau sudah terhapus tetap 204). */
    public function destroy(Request $request, string $attachment, ManageAttachments $attachments): Response
    {
        $attachments->delete($request->user(), $attachment);

        return response()->noContent();
    }
}
