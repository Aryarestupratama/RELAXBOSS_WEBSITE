<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Relaxplan;

use Illuminate\Foundation\Http\FormRequest;

/**
 * API-P001. `cursor` kosong berarti tarik penuh. Keabsahan isi kursor diperiksa di controller.
 */
final class PullSyncRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $max = (int) config('relaxboss.relaxplan.sync.pull_max_limit');

        return [
            'cursor' => ['nullable', 'string', 'max:200'],
            'limit' => ['nullable', 'integer', "between:1,{$max}"],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $max = (int) config('relaxboss.relaxplan.sync.pull_max_limit');

        return [
            'cursor.string' => 'Penanda sinkron tidak valid.',
            'cursor.max' => 'Penanda sinkron tidak valid.',
            'limit.integer' => 'Jumlah per halaman tidak valid.',
            'limit.between' => "Jumlah per halaman harus antara 1 dan {$max}.",
        ];
    }
}
