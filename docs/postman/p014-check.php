<?php

// TASK-P014: pemeriksaan manual fitur AI `todo` (enum, pool key, prompt, preflight, label admin). Dijalankan DI DALAM tinker:
//   php artisan tinker
//   include 'docs/postman/p014-check.php';
// Tidak memanggil Groq, tidak membuat pengguna atau token, tidak menulis ke database. Key uji hanya string palsu yang
// dipasang sementara di config memori. Mencetak PASS, FAIL, atau INFO per pemeriksaan dan ringkasan di akhir.

use App\Enums\AiFeature;
use App\Services\Admin\AdminStatsService;
use App\Services\Ai\GroqKeyManager;
use App\Services\Ai\PromptLoader;
use App\Services\Preflight\ProductionReadiness;

$p014fail = 0;
$p014check = function (string $name, bool $ok) use (&$p014fail): void {
    echo ($ok ? 'PASS ' : 'FAIL ').$name."\n";
    if (! $ok) {
        $p014fail++;
    }
};

$p014check('enum: AiFeature::from("todo") adalah Todo', AiFeature::from('todo') === AiFeature::Todo);
$p014check('enum: tiga fitur (chat, assessment, todo)', array_map(fn (AiFeature $f) => $f->value, AiFeature::cases()) === ['chat', 'assessment', 'todo']);

$features = (array) config('relaxboss.ai.features.todo');
$p014check('config: blok ai.features.todo lengkap', array_keys($features) === ['prompt', 'model', 'fallback_model', 'max_completion_tokens', 'reasoning_effort', 'timeout']);
$p014check('config: max_completion_tokens todo bilangan bulat positif', (int) $features['max_completion_tokens'] > 0);
$p014check('config: ai.keys.todo berupa larik', is_array(config('relaxboss.ai.keys.todo')));
$p014check('config: berkas prompt todo ada', is_file(resource_path('prompts/'.$features['prompt'])));

$loader = app(PromptLoader::class);
$prompt = $loader->load(AiFeature::Todo);
echo 'INFO prompt todo versi '.$prompt->version.', placeholder='.($prompt->isPlaceholder ? 'ya (isi prompt asli sebelum P013)' : 'tidak')."\n";
$p014check('prompt: PromptLoader membaca berkas todo', $prompt->content !== '');

$original = config('relaxboss.ai.keys.todo');
$keys = app(GroqKeyManager::class);
config(['relaxboss.ai.keys.todo' => []]);
$p014check('pool: tanpa key, hasKeys(Todo) false', $keys->hasKeys(AiFeature::Todo) === false);
config(['relaxboss.ai.keys.todo' => ['key-palsu-1', 'key-palsu-2']]);
$p014check('pool: dua key palsu, hasKeys(Todo) true', $keys->hasKeys(AiFeature::Todo) === true);
$p014check('pool: pool todo terpisah dari chat dan assessment', $keys->hasKeys(AiFeature::Chat) === ! empty(config('relaxboss.ai.keys.chat')) && $keys->hasKeys(AiFeature::Assessment) === ! empty(config('relaxboss.ai.keys.assessment')));
config(['relaxboss.ai.keys.todo' => $original]);

$checks = collect(app(ProductionReadiness::class)->allChecks())->keyBy('id');
$p014check('preflight: ada pemeriksaan prompt_todo', $checks->has('prompt_todo'));
$p014check('preflight: ada pemeriksaan ai_keys_todo (tidak blocking)', $checks->has('ai_keys_todo') && $checks->get('ai_keys_todo')->blocking === false);
echo 'INFO preflight prompt_todo '.($checks->get('prompt_todo')?->passed ? 'hijau' : 'merah (wajar sampai prompt diisi)')."\n";
echo 'INFO preflight ai_keys_todo '.($checks->get('ai_keys_todo')?->passed ? 'hijau' : 'kuning (wajar sampai GROQ_KEYS_TODO diisi)')."\n";

$labels = (new ReflectionClassConstant(AdminStatsService::class, 'AI_FEATURE_LABELS'))->getValue();
$p014check('admin: label statistik AI untuk todo ada', ($labels['todo'] ?? null) === 'Relaxplan (Bagi tugas)');

echo "\n".($p014fail === 0 ? 'SEMUA LULUS' : $p014fail.' GAGAL')."\n";
