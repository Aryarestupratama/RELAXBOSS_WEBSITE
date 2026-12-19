<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Relaxplan;

use App\Services\Relaxplan\TaskSplitPlanner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * API-P003 (FR-P012). Memeriksa bentuk dan batas isian. Pemeriksaan yang butuh data server (kategori milik sendiri,
 * tenggat tidak di masa lalu, rentang, hari tersedia) ada di Action `SplitTask`. Hanya isian formulir yang diterima;
 * kunci lain diabaikan dan tidak pernah diteruskan ke AI (RULE-P082).
 */
final class SplitTaskRequest extends FormRequest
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
        $titleMax = (int) config('relaxboss.relaxplan.title_max_chars');
        $noteMax = (int) config('relaxboss.relaxplan.split_note_max_chars');
        $minutesMin = (int) config('relaxboss.relaxplan.split_minutes_min');
        $minutesMax = (int) config('relaxboss.relaxplan.split_minutes_max');
        $estimateMin = (int) config('relaxboss.relaxplan.split_estimate_min');
        $estimateMax = (int) config('relaxboss.relaxplan.split_estimate_max');

        return [
            'title' => ['required', 'string', "max:{$titleMax}"],
            'category_id' => ['nullable', 'uuid'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'deadline' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'minutes_per_day' => ['required', 'integer', "between:{$minutesMin},{$minutesMax}"],
            'skip_weekdays' => ['nullable', 'array', 'max:7'],
            'skip_weekdays.*' => ['integer', 'between:1,7', 'distinct'],
            'estimate_minutes' => ['nullable', 'integer', "between:{$estimateMin},{$estimateMax}"],
            'note' => ['nullable', 'string', "max:{$noteMax}"],
            'preferred_period' => ['nullable', 'string', Rule::in(array_keys(TaskSplitPlanner::PERIODS))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $titleMax = (int) config('relaxboss.relaxplan.title_max_chars');
        $noteMax = (int) config('relaxboss.relaxplan.split_note_max_chars');
        $minutesMin = (int) config('relaxboss.relaxplan.split_minutes_min');
        $minutesMax = (int) config('relaxboss.relaxplan.split_minutes_max');
        $estimateMin = (int) config('relaxboss.relaxplan.split_estimate_min');
        $estimateMax = (int) config('relaxboss.relaxplan.split_estimate_max');

        return [
            'title.required' => 'Nama tugas wajib diisi.',
            'title.string' => 'Nama tugas tidak valid.',
            'title.max' => "Nama tugas maksimal {$titleMax} karakter.",
            'category_id.uuid' => 'Kategori tidak valid.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'start_date.date_format' => 'Tanggal mulai tidak valid.',
            'deadline.required' => 'Tenggat wajib diisi.',
            'deadline.date_format' => 'Tenggat tidak valid.',
            'deadline.after_or_equal' => 'Tenggat tidak boleh sebelum tanggal mulai.',
            'minutes_per_day.required' => 'Waktu per hari wajib diisi.',
            'minutes_per_day.integer' => 'Waktu per hari harus berupa angka menit.',
            'minutes_per_day.between' => "Waktu per hari antara {$minutesMin} dan {$minutesMax} menit.",
            'skip_weekdays.array' => 'Hari yang dilewati tidak valid.',
            'skip_weekdays.max' => 'Hari yang dilewati tidak valid.',
            'skip_weekdays.*.integer' => 'Hari yang dilewati tidak valid.',
            'skip_weekdays.*.between' => 'Hari yang dilewati tidak valid.',
            'skip_weekdays.*.distinct' => 'Hari yang dilewati tidak boleh sama.',
            'estimate_minutes.integer' => 'Estimasi harus berupa angka menit.',
            'estimate_minutes.between' => "Estimasi antara {$estimateMin} dan {$estimateMax} menit.",
            'note.string' => 'Catatan tidak valid.',
            'preferred_period.in' => 'Jam belajar favorit tidak valid.',
            'preferred_period.string' => 'Jam belajar favorit tidak valid.',
            'note.max' => "Catatan maksimal {$noteMax} karakter.",
        ];
    }
}
