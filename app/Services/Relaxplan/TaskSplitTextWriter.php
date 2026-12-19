<?php

declare(strict_types=1);

namespace App\Services\Relaxplan;

use App\Contracts\ChatCompletionClient;
use App\Enums\AiFeature;
use App\Exceptions\AiUnavailableException;
use App\Services\Ai\PromptLoader;

/**
 * Menyusun judul dan deskripsi tiap bagian lewat AI (API-P003, Architecture 6.2). AI TIDAK menghitung porsi,
 * tanggal, atau menit (RULE-P080); itu sudah dihitung `TaskSplitPlanner`.
 *
 * Yang dikirim ke penyedia AI hanya isian formulir (RULE-P082, FR-P018): nama tugas, nama kategori, catatan,
 * estimasi total tugas (opsional, FR-P012a; hanya konteks, AI tidak menghitung dan tidak menulisnya), menit per hari, nama hari yang dilewati, dan tanggal tiap bagian. Tanpa ID, email, nama pengguna, lampiran,
 * atau tugas lain. Isian pengguna dikirim sebagai nilai JSON di pesan `user`, bukan disisipkan ke teks prompt,
 * jadi diperlakukan sebagai data (RULE-036 web). Prompt sistem milik founder; berkas yang masih `[PLACEHOLDER]`
 * tidak pernah dikirim: dianggap AI tidak tersedia, pemanggil memakai teks cadangan.
 *
 * Kontrak keluaran untuk prompt: `{"parts":[{"title":"...","description":"..."}]}` dengan jumlah bagian tepat
 * sama dengan `jumlah_bagian` pada masukan, urut sesuai `bagian`. Isi masukan dan keluaran tidak masuk log.
 */
final class TaskSplitTextWriter
{
    private const WEEKDAY_NAMES = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    public function __construct(
        private readonly ChatCompletionClient $client,
        private readonly PromptLoader $prompts,
        private readonly TaskSplitTextParser $parser,
    ) {}

    /**
     * @param  list<int>  $skipWeekdays  nomor hari ISO 1..7
     * @param  list<string>  $dates  tanggal tiap bagian (Y-m-d), urut
     * @return list<array{title: string, description: string}> satu per tanggal
     *
     * @throws AiUnavailableException bila AI gagal, prompt belum diisi, atau keluaran tidak sah
     */
    public function write(string $title, ?string $category, ?string $note, int $minutesPerDay, array $skipWeekdays, array $dates, ?int $estimateMinutes = null): array
    {
        $prompt = $this->prompts->load(AiFeature::Todo);

        if ($prompt->isPlaceholder) {
            throw new AiUnavailableException('prompt_placeholder');
        }

        $completion = $this->client->complete(
            AiFeature::Todo,
            [
                ['role' => 'system', 'content' => $prompt->content],
                ['role' => 'user', 'content' => $this->payload($title, $category, $note, $minutesPerDay, $skipWeekdays, $dates, $estimateMinutes)],
            ],
            $this->responseFormat(),
        );

        return $this->parser->parse(
            $completion->content,
            count($dates),
            (int) config('relaxboss.relaxplan.title_max_chars'),
            (int) config('relaxboss.relaxplan.description_max_chars'),
        );
    }

    /**
     * Keluaran terstruktur (json_schema). Null bila dimatikan lewat `AI_TODO_STRUCTURED_OUTPUT=false`.
     *
     * @return array<string, mixed>|null
     */
    public function responseFormat(): ?array
    {
        if (! (bool) config('relaxboss.ai.features.todo.structured_output', true)) {
            return null;
        }

        return [
            'type' => 'json_schema',
            'json_schema' => [
                'name' => 'relaxplan_split',
                'strict' => false,
                'schema' => [
                    'type' => 'object',
                    'properties' => [
                        'parts' => [
                            'type' => 'array',
                            'items' => [
                                'type' => 'object',
                                'properties' => [
                                    'title' => ['type' => 'string'],
                                    'description' => ['type' => 'string'],
                                ],
                                'required' => ['title', 'description'],
                                'additionalProperties' => false,
                            ],
                        ],
                    ],
                    'required' => ['parts'],
                    'additionalProperties' => false,
                ],
            ],
        ];
    }

    /**
     * @param  list<int>  $skipWeekdays
     * @param  list<string>  $dates
     */
    private function payload(string $title, ?string $category, ?string $note, int $minutesPerDay, array $skipWeekdays, array $dates, ?int $estimateMinutes): string
    {
        $parts = [];

        foreach ($dates as $index => $date) {
            $parts[] = ['no' => $index + 1, 'tanggal' => $date];
        }

        return json_encode(
            [
                'tugas' => $this->clean($title),
                'kategori' => $category === null ? null : $this->clean($category),
                'catatan' => $note === null || trim($note) === '' ? null : $this->clean($note),
                'estimasi_total_menit' => $estimateMinutes,
                'menit_per_hari' => $minutesPerDay,
                'hari_dilewati' => array_values(array_map(
                    static fn (int $day): string => self::WEEKDAY_NAMES[$day],
                    array_filter($skipWeekdays, static fn (int $day): bool => isset(self::WEEKDAY_NAMES[$day])),
                )),
                'jumlah_bagian' => count($dates),
                'bagian' => $parts,
            ],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR,
        );
    }

    private function clean(string $text): string
    {
        return trim((string) preg_replace('/[^\P{C}\n]+/u', '', $text));
    }
}
