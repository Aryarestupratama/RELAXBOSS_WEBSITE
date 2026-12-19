<?php

declare(strict_types=1);

namespace App\Actions\Relaxplan;

use App\Exceptions\AiUnavailableException;
use App\Exceptions\SplitQuotaExceededException;
use App\Models\User;
use App\Services\Relaxplan\SplitQuota;
use App\Services\Relaxplan\TaskSplitPlanner;
use App\Services\Relaxplan\TaskSplitTextParser;
use App\Services\Relaxplan\TaskSplitTextWriter;
use App\Support\Wib;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * API-P003: bagi satu tugas ke hari-hari yang tersedia (FR-P012, P013, P016; Architecture 6.2).
 *
 * Urutan: (1) pemeriksaan isi yang butuh data server (kategori milik sendiri, tenggat tidak di masa lalu,
 * rentang, hari tersedia); (2) porsi per hari dihitung `TaskSplitPlanner`, deterministik; (3) kuota harian;
 * (3b) jam blok tiap hari bila `preferred_period` diisi (`TaskSplitPlanner::block`, deterministik, tidak ke AI);
 * (3c) kekurangan estimasi `estimate_minutes` (FR-P012a, `TaskSplitPlanner::estimateShortfall`; peringatan saja, tidak menolak);
 * (4) judul dan deskripsi dari AI, atau teks cadangan "Bagian n dari N" bila AI gagal (`ai_text = false`);
 * (5) satu baris catatan di `relaxplan_split_requests` tanpa isi (RULE-P083).
 *
 * Tidak membuat tugas atau rencana: hanya klien yang menerapkan hasilnya (RULE-P081). Isi permintaan dan
 * keluaran tidak masuk log (RULE-040); log hanya jumlah hari, ada tidaknya teks AI, dan durasi.
 */
final class SplitTask
{
    public function __construct(
        private readonly TaskSplitPlanner $planner,
        private readonly TaskSplitTextWriter $writer,
        private readonly SplitQuota $quota,
    ) {}

    /**
     * @param  array{title: string, category_id?: string|null, start_date: string, deadline: string, minutes_per_day: int, skip_weekdays?: list<int>|null, estimate_minutes?: int|null, note?: string|null, preferred_period?: string|null}  $input  sudah divalidasi `SplitTaskRequest`
     * @return array{method: string, ai_text: bool, preferred_period: string|null, total_days: int, items: list<array<string, mixed>>, skipped: list<array{date: string, reason: string}>, estimate_shortfall_minutes: int|null, remaining_today: int}
     *
     * @throws ValidationException isi tidak dapat dibagi (kategori, tenggat lewat, rentang, semua hari dilewati)
     * @throws SplitQuotaExceededException kuota harian habis
     */
    public function handle(User $user, array $input): array
    {
        $started = microtime(true);

        $skip = array_values(array_unique(array_map('intval', $input['skip_weekdays'] ?? [])));
        $categoryName = $this->categoryName($user, $input['category_id'] ?? null);

        $start = new DateTimeImmutable($input['start_date']);
        $deadline = new DateTimeImmutable($input['deadline']);
        $today = new DateTimeImmutable($this->today($user));

        if ($deadline < $today) {
            throw ValidationException::withMessages(['deadline' => 'Tenggatnya sudah lewat. Pilih hari ini atau sesudahnya.']);
        }

        // Hari yang sudah lewat tidak bisa dijadwalkan: pembagian dimulai dari hari ini (tanggal di respons menunjukkan hasilnya).
        if ($start < $today) {
            $start = $today;
        }

        $maxDays = (int) config('relaxboss.relaxplan.split_max_days');

        if (TaskSplitPlanner::calendarDays($start, $deadline) > $maxDays) {
            throw ValidationException::withMessages(['deadline' => "Rentangnya terlalu panjang. Maksimal {$maxDays} hari."]);
        }

        $plan = $this->planner->plan($start, $deadline, (int) $input['minutes_per_day'], $skip);

        if ($plan['days'] === []) {
            throw ValidationException::withMessages(['skip_weekdays' => 'Semua harinya dilewati. Sisakan setidaknya satu hari.']);
        }

        $limit = $this->quota->limit();

        if ($this->quota->remaining($user) <= 0) {
            throw new SplitQuotaExceededException($limit);
        }

        $dates = array_column($plan['days'], 'date');
        $estimate = isset($input['estimate_minutes']) ? (int) $input['estimate_minutes'] : null;
        $aiText = true;

        try {
            $texts = $this->writer->write(
                (string) $input['title'],
                $categoryName,
                isset($input['note']) ? (string) $input['note'] : null,
                (int) $input['minutes_per_day'],
                $skip,
                $dates,
                $estimate,
            );
        } catch (AiUnavailableException $exception) {
            // Alasan singkat saja (mis. `timeout`, `no_keys`, `invalid_response`), tanpa isi.
            Log::info('relaxplan.split_fallback', ['reason' => $exception->reason]);
            $aiText = false;
            $texts = TaskSplitTextParser::fallback(count($dates));
        }

        $period = $input['preferred_period'] ?? null;
        $block = is_string($period) ? $this->planner->block((int) $input['minutes_per_day'], $period) : null;

        $items = [];

        foreach ($plan['days'] as $index => $day) {
            $items[] = [
                'date' => $day['date'],
                'portion_percent' => $day['portion_percent'],
                'minutes' => $day['minutes'],
                'start_time' => $block['start_time'] ?? null,
                'end_time' => $block['end_time'] ?? null,
                'title' => $texts[$index]['title'],
                'description' => $texts[$index]['description'],
            ];
        }

        $durationMs = (int) round((microtime(true) - $started) * 1000);

        $this->record($user, $aiText, count($items), $durationMs);

        Log::info('relaxplan.split', ['days' => count($items), 'ai_text' => $aiText, 'duration_ms' => $durationMs]);

        return [
            'method' => TaskSplitPlanner::METHOD,
            'ai_text' => $aiText,
            'preferred_period' => is_string($period) ? $period : null,
            'total_days' => count($items),
            'items' => $items,
            'skipped' => $plan['skipped'],
            'estimate_shortfall_minutes' => TaskSplitPlanner::estimateShortfall($estimate, $plan['days']),
            'remaining_today' => $this->quota->remaining($user),
        ];
    }

    /** Nama kategori milik pengguna (bukan terhapus), atau null bila tidak ada kategori. */
    private function categoryName(User $user, ?string $categoryId): ?string
    {
        if ($categoryId === null) {
            return null;
        }

        $name = DB::table('relaxplan_categories')
            ->where('id', $categoryId)
            ->where('user_id', $user->getKey())
            ->whereNull('deleted_at')
            ->value('name');

        if (! is_string($name)) {
            throw ValidationException::withMessages(['category_id' => 'Kategori tidak ditemukan.']);
        }

        return $name;
    }

    /**
     * Tanggal "hari ini" menurut jam awal hari milik pengguna (`relaxplan_settings.day_start_hour`, bawaan di config):
     * pukul 02.00 dengan jam awal 04.00 masih dihitung hari sebelumnya, sama dengan aplikasi (RULE-P033).
     * Acuan zona waktu: WIB, zona produk (RULE-035).
     */
    private function today(User $user): string
    {
        $hour = DB::table('relaxplan_settings')->where('user_id', $user->getKey())->value('day_start_hour');
        $hour = is_numeric($hour) ? (int) $hour : (int) config('relaxboss.relaxplan.default_day_start_hour');

        return Wib::now()->subHours($hour)->format('Y-m-d');
    }

    private function record(User $user, bool $aiText, int $days, int $durationMs): void
    {
        DB::table('relaxplan_split_requests')->insert([
            'user_id' => $user->getKey(),
            'created_at' => CarbonImmutable::now('UTC')->format('Y-m-d H:i:s.u'),
            'success' => true,
            'ai_text' => $aiText,
            'days_count' => $days,
            'duration_ms' => $durationMs,
        ]);
    }
}
