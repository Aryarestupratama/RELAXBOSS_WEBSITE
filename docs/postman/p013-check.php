<?php

// TASK-P013: pemeriksaan manual Action `SplitTask` terhadap database lokal sungguhan. Dijalankan DI DALAM tinker:
//   php artisan tinker
//   include 'docs/postman/p013-check.php';
// Tidak memanggil Groq: klien AI diganti objek palsu. Membuat satu akun sementara p013-check@example.test, satu berkas
// prompt sementara di resources/prompts (dihapus di akhir), dan baris catatan permintaan milik akun itu; semuanya
// dibersihkan di akhir (juga bila ada galat). Mencetak PASS, FAIL, atau INFO dan ringkasan di akhir.

use App\Actions\Relaxplan\SplitTask;
use App\Contracts\ChatCompletionClient;
use App\DTOs\AiCompletion;
use App\Enums\AiFeature;
use App\Exceptions\AiUnavailableException;
use App\Exceptions\SplitQuotaExceededException;
use App\Models\User;
use App\Services\Ai\PromptLoader;
use App\Services\Relaxplan\SplitQuota;
use App\Services\Relaxplan\TaskSplitPlanner;
use App\Services\Relaxplan\TaskSplitTextParser;
use App\Services\Relaxplan\TaskSplitTextWriter;
use App\Support\Wib;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

$p013fail = 0;
$p013check = function (string $name, bool $ok) use (&$p013fail): void {
    echo ($ok ? 'PASS ' : 'FAIL ').$name."\n";
    if (! $ok) {
        $p013fail++;
    }
};

$p013client = new class implements ChatCompletionClient
{
    public int $calls = 0;

    /** @var list<array{role: string, content: string}> */
    public array $messages = [];

    public ?array $format = null;

    public mixed $reply = null;

    public function complete(AiFeature $feature, array $messages, ?array $responseFormat = null): AiCompletion
    {
        $this->calls++;
        $this->messages = $messages;
        $this->format = $responseFormat;

        if ($this->reply instanceof Throwable) {
            throw $this->reply;
        }

        return new AiCompletion((string) $this->reply, 'model-palsu', 1, 1);
    }
};

$p013ai = fn (int $count): string => json_encode(['parts' => array_map(
    fn (int $i): array => ['title' => "Judul AI {$i}", 'description' => "Isi {$i}"],
    range(1, $count),
)], JSON_UNESCAPED_UNICODE);

$p013promptFile = 'p013-check.tmp.md';
$p013promptPath = resource_path('prompts/'.$p013promptFile);
$p013originalPrompt = config('relaxboss.ai.features.todo.prompt');
$p013user = null;

try {
    // --- rute, limiter, config ---
    $route = app('router')->getRoutes()->getByName('api.v1.relaxplan.split');
    $p013check('rute: api.v1.relaxplan.split ada', $route !== null);
    $p013check('rute: POST api/v1/relaxplan/split', $route !== null && $route->uri() === 'api/v1/relaxplan/split' && in_array('POST', $route->methods(), true));
    $middleware = $route?->gatherMiddleware() ?? [];
    foreach (['ability:relaxplan', 'api.verified', 'relaxplan.consent', 'throttle:relaxplan-split'] as $m) {
        $p013check("rute: middleware {$m}", in_array($m, $middleware, true));
    }
    $p013check('limiter: relaxplan-split terdaftar', RateLimiter::limiter('relaxplan-split') !== null);
    $p013check('config: split_per_day 10, split_per_minute 3, split_max_days 31, split_minutes 15..720, jam awal bawaan 4', (int) config('relaxboss.relaxplan.split_per_day') === 10 && (int) config('relaxboss.relaxplan.split_per_minute') === 3 && (int) config('relaxboss.relaxplan.split_max_days') === 31 && (int) config('relaxboss.relaxplan.split_minutes_min') === 15 && (int) config('relaxboss.relaxplan.split_minutes_max') === 720 && (int) config('relaxboss.relaxplan.default_day_start_hour') === 4);
    $p013check('tabel catatan: hanya kolom teknis, tanpa kolom isi', Schema::getColumnListing('relaxplan_split_requests') === ['id', 'user_id', 'created_at', 'success', 'ai_text', 'days_count', 'duration_ms']);

    // --- data sementara ---
    User::where('email', 'p013-check@example.test')->delete();
    $p013user = User::factory()->create(['email' => 'p013-check@example.test']);
    $categoryId = (string) Str::uuid();
    $now = now()->utc()->format('Y-m-d H:i:s.u');
    DB::table('relaxplan_categories')->insert([
        'id' => $categoryId, 'user_id' => $p013user->id, 'name' => 'Kuliah', 'color_key' => 'lavender', 'icon_key' => 'book-open',
        'sort_order' => 0, 'is_default' => false, 'created_at' => $now, 'updated_at' => $now,
    ]);
    file_put_contents($p013promptPath, "<!-- prompt-version: p013-check -->\nPROMPT UJI SEMENTARA.\n");

    $build = fn (): SplitTask => new SplitTask(
        new TaskSplitPlanner,
        new TaskSplitTextWriter($p013client, new PromptLoader, new TaskSplitTextParser),
        new SplitQuota,
    );
    $in = fn (array $o = []): array => array_merge([
        'title' => 'Laporan Praktikum Termodinamika', 'category_id' => null, 'start_date' => Wib::now()->addDay()->format('Y-m-d'),
        'deadline' => Wib::now()->addDays(7)->format('Y-m-d'), 'minutes_per_day' => 120, 'skip_weekdays' => [7], 'note' => null,
    ], $o);
    $used = fn (): int => DB::table('relaxplan_split_requests')->where('user_id', $p013user->id)->count();

    // --- placeholder (berkas prompt asli todo) ---
    $isPlaceholder = (new PromptLoader)->load(AiFeature::Todo)->isPlaceholder;
    echo 'INFO prompt todo asli placeholder='.($isPlaceholder ? 'ya' : 'tidak')."\n";
    $p013client->calls = 0;
    $p013client->reply = $p013ai(6);
    $r = $build()->handle($p013user, $in());
    if ($isPlaceholder) {
        $p013check('placeholder: AI tidak dipanggil, teks cadangan', $p013client->calls === 0 && $r['ai_text'] === false && $r['items'][0]['title'] === 'Bagian 1 dari 6');
    } else {
        echo "INFO prompt asli sudah diisi: pemeriksaan placeholder dilewati\n";
    }
    DB::table('relaxplan_split_requests')->where('user_id', $p013user->id)->delete();

    // --- prompt sementara + klien palsu ---
    config(['relaxboss.ai.features.todo.prompt' => $p013promptFile]);
    $p013client->calls = 0;
    $p013client->reply = $p013ai(6);
    $r = $build()->handle($p013user, $in(['category_id' => $categoryId, 'note' => 'butuh 3 grafik']));
    $p013check('AI: ai_text true, judul dari AI, 6 hari', $r['ai_text'] === true && $r['total_days'] === 6 && $r['items'][0]['title'] === 'Judul AI 1' && $p013client->calls === 1);
    $p013check('AI: porsi 100 dan dari server', array_sum(array_column($r['items'], 'portion_percent')) === 100 && $r['method'] === 'even_spread');
    $p013check('AI: satu Minggu dilewati', count($r['skipped']) === 1 && $r['skipped'][0]['reason'] === 'skip_weekday');
    $p013check('AI: sisa kuota 9', $r['remaining_today'] === 9);
    $payload = json_decode($p013client->messages[1]['content'], true);
    $p013check('payload: hanya isian formulir', array_keys($payload) === ['tugas', 'kategori', 'catatan', 'menit_per_hari', 'hari_dilewati', 'jumlah_bagian', 'bagian'] && $payload['kategori'] === 'Kuliah' && $payload['hari_dilewati'] === ['Minggu']);
    $p013check('payload: tanpa ID atau email pengguna dan tanpa ID kategori', ! str_contains($p013client->messages[1]['content'], (string) $categoryId) && ! str_contains($p013client->messages[1]['content'], 'p013-check@'));
    $p013check('prompt sistem dikirim tanpa baris versi', $p013client->messages[0]['content'] === 'PROMPT UJI SEMENTARA.');
    $p013check('response_format json_schema', ($p013client->format['type'] ?? null) === 'json_schema');
    $row = (array) DB::table('relaxplan_split_requests')->where('user_id', $p013user->id)->first();
    $p013check('catatan: ai_text 1, success 1, days 6, tanpa isi tugas', (int) $row['ai_text'] === 1 && (int) $row['success'] === 1 && (int) $row['days_count'] === 6 && ! str_contains(json_encode($row), 'Praktikum'));

    // --- fallback tidak mengurangi kuota ---
    foreach ([['keluaran bukan JSON', 'Hari 1: kerjakan'], ['jumlah salah', $p013ai(2)], ['AI tidak tersedia', new AiUnavailableException('timeout')]] as [$label, $reply]) {
        $p013client->reply = $reply;
        $r = $build()->handle($p013user, $in());
        $p013check("fallback ({$label}): ai_text false dan kuota tetap 9", $r['ai_text'] === false && $r['items'][5]['title'] === 'Bagian 6 dari 6' && $r['remaining_today'] === 9);
    }

    // --- validasi ---
    $errorField = function (array $input) use ($build, $p013user): ?string {
        try {
            $build()->handle($p013user, $input);
        } catch (ValidationException $e) {
            return (string) array_key_first($e->errors());
        }

        return null;
    };
    $before = $used();
    $p013check('validasi: tenggat kemarin -> deadline', $errorField($in(['start_date' => Wib::now()->subDays(5)->format('Y-m-d'), 'deadline' => Wib::now()->subDays(3)->format('Y-m-d')])) === 'deadline');
    $p013check('validasi: 41 hari -> deadline', $errorField($in(['deadline' => Wib::now()->addDays(41)->format('Y-m-d')])) === 'deadline');
    $p013check('validasi: semua hari dilewati -> skip_weekdays', $errorField($in(['start_date' => Wib::now()->addDay()->format('Y-m-d'), 'deadline' => Wib::now()->addDay()->format('Y-m-d'), 'skip_weekdays' => [1, 2, 3, 4, 5, 6, 7]])) === 'skip_weekdays');
    $p013check('validasi: kategori tidak dikenal -> category_id', $errorField($in(['category_id' => (string) Str::uuid()])) === 'category_id');
    $p013check('validasi: tidak ada baris catatan baru dan AI tidak dipanggil lagi', $used() === $before);

    // --- batas hari WIB pada kuota ---
    DB::table('relaxplan_split_requests')->where('user_id', $p013user->id)->delete();
    $startUtc = Wib::startOfDay()->utc();
    $insert = function (string $at, int $times, bool $ai) use ($p013user): void {
        for ($i = 0; $i < $times; $i++) {
            DB::table('relaxplan_split_requests')->insert(['user_id' => $p013user->id, 'created_at' => $at, 'success' => true, 'ai_text' => $ai, 'days_count' => 3, 'duration_ms' => 10]);
        }
    };
    $insert($startUtc->subSecond()->format('Y-m-d H:i:s.u'), 10, true);
    $p013check('kuota: 10 catatan sebelum 00.00 WIB tidak dihitung', (new SplitQuota)->used($p013user) === 0);
    $insert($startUtc->format('Y-m-d H:i:s.u'), 10, false);
    $p013check('kuota: catatan cadangan tidak dihitung', (new SplitQuota)->used($p013user) === 0);
    $insert($startUtc->addSecond()->format('Y-m-d H:i:s.u'), 10, true);
    $p013check('kuota: 10 catatan teks AI sesudah 00.00 WIB dihitung', (new SplitQuota)->used($p013user) === 10 && (new SplitQuota)->remaining($p013user) === 0);
    $p013client->calls = 0;
    try {
        $build()->handle($p013user, $in());
        $p013check('kuota habis: permintaan ditolak', false);
    } catch (SplitQuotaExceededException $e) {
        $p013check('kuota habis: SplitQuotaExceededException, batas 10, AI tidak dipanggil', $e->limit === 10 && $p013client->calls === 0);
    }
    $p013check('kuota: detik sampai reset antara 1 dan 86400', (new SplitQuota)->secondsUntilReset() >= 1 && (new SplitQuota)->secondsUntilReset() <= 86400);
} finally {
    @unlink($p013promptPath);
    config(['relaxboss.ai.features.todo.prompt' => $p013originalPrompt]);
    if ($p013user !== null) {
        $p013user->delete(); // cascade: kategori dan catatan permintaan ikut terhapus
    }
}

echo "\n".($p013fail === 0 ? 'SEMUA LULUS' : $p013fail.' GAGAL')."\n";
