<?php

declare(strict_types=1);

namespace App\Actions\Assessment;

use App\Enums\CrisisLayer;
use App\Models\AssessmentAttempt;
use App\Models\CrisisEvent;
use App\Services\Chat\CrisisDetector;
use Illuminate\Support\Facades\DB;

/**
 * Menyimpan jawaban PFA (terenkripsi) dan memeriksa indikasi krisis. Array kosong berarti langkah dilewati; `null`
 * berarti belum memutuskan.
 *
 * Bila terindikasi krisis: jawaban tetap disimpan, kejadian dicatat sebagai hitungan saja, dan mengembalikan true.
 * Jawaban tersebut tidak pernah dikirim ke AI. Isi jawaban tidak boleh masuk log.
 */
final class SaveAssessmentContext
{
    public function __construct(private readonly CrisisDetector $crisis) {}

    /**
     * @param  array<string, string>  $answers  `{sub_scale: jawaban}`, sudah dibersihkan
     * @return bool true bila ada jawaban yang terindikasi krisis
     */
    public function handle(AssessmentAttempt $attempt, array $answers): bool
    {
        $isCrisis = false;

        foreach ($answers as $answer) {
            if ($this->crisis->detect($answer) !== null) {
                $isCrisis = true;

                break;
            }
        }

        DB::transaction(function () use ($attempt, $answers, $isCrisis): void {
            $attempt->user_context = $answers;
            $attempt->save();

            if ($isCrisis) {
                CrisisEvent::query()->create(['layer' => CrisisLayer::PfaRule]);
            }
        });

        return $isCrisis;
    }
}
