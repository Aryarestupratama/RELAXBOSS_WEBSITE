<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Relaxplan;

use App\Enums\RelaxplanEntity;
use App\Support\ApiError;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

/**
 * API-P002. Memeriksa amplop saja; isi `data` tiap mutasi diperiksa per mutasi di `ApplySyncMutations`,
 * agar satu mutasi yang salah tidak menggagalkan seluruh antrean. Tubuh melebihi batas dijawab 413.
 */
final class PushSyncRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $max = (int) config('relaxboss.relaxplan.sync.max_body_bytes');

        if (strlen($this->getContent()) > $max) {
            throw new HttpResponseException(ApiError::response(
                'payload_too_large',
                'Data yang dikirim terlalu besar. Aplikasi akan mengirimnya lagi sedikit demi sedikit.',
                413,
            ));
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $maxMutations = (int) config('relaxboss.relaxplan.sync.max_mutations');

        return [
            'device_id' => ['required', 'uuid'],
            'mutations' => ['required', 'array', 'min:1', "max:{$maxMutations}"],
            'mutations.*.mutation_id' => ['required', 'uuid'],
            'mutations.*.entity' => ['required', 'string', Rule::enum(RelaxplanEntity::class)],
            'mutations.*.op' => ['required', 'string', 'in:upsert,delete'],
            'mutations.*.id' => ['required', 'string', 'max:36'],
            'mutations.*.data' => ['required_if:mutations.*.op,upsert', 'nullable', 'array'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxMutations = (int) config('relaxboss.relaxplan.sync.max_mutations');

        return [
            'device_id.required' => 'Identitas perangkat tidak ada.',
            'device_id.uuid' => 'Identitas perangkat tidak valid.',
            'mutations.required' => 'Tidak ada perubahan untuk dikirim.',
            'mutations.array' => 'Daftar perubahan tidak valid.',
            'mutations.min' => 'Tidak ada perubahan untuk dikirim.',
            'mutations.max' => "Terlalu banyak perubahan dalam satu kiriman (maksimal {$maxMutations}).",
            'mutations.*.mutation_id.required' => 'Identitas perubahan tidak ada.',
            'mutations.*.mutation_id.uuid' => 'Identitas perubahan tidak valid.',
            'mutations.*.entity.required' => 'Jenis data tidak ada.',
            'mutations.*.entity.enum' => 'Jenis data tidak dikenal.',
            'mutations.*.op.required' => 'Jenis perubahan tidak ada.',
            'mutations.*.op.in' => 'Jenis perubahan tidak dikenal.',
            'mutations.*.id.required' => 'ID data tidak ada.',
            'mutations.*.id.max' => 'ID data tidak valid.',
            'mutations.*.data.required_if' => 'Isi perubahan tidak ada.',
            'mutations.*.data.array' => 'Isi perubahan tidak valid.',
        ];
    }
}
