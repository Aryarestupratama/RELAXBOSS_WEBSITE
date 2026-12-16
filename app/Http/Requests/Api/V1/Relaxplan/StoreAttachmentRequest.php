<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Relaxplan;

use Illuminate\Foundation\Http\FormRequest;

/**
 * API-P004: badan multipart `id` (UUID buatan klien, kunci idempotensi unggah ulang), `owner_type` (`task` atau
 * `note`), `owner_id`, dan `file`. Ukuran dan tipe berkas diperiksa di `ManageAttachments` (kode 413 dan 415 yang
 * tidak bisa dihasilkan aturan validasi); di sini hanya bentuk isiannya.
 */
final class StoreAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'id' => ['required', 'uuid'],
            'owner_type' => ['required', 'string', 'in:task,note'],
            'owner_id' => ['required', 'uuid'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Isian ini wajib diisi.',
            'uuid' => 'ID tidak valid.',
            'in' => 'Pilihan tidak dikenal.',
        ];
    }
}
