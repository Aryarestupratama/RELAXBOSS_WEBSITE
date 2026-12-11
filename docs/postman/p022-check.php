<?php

// TASK-P022: pemeriksaan manual consent AI Relaxplan terhadap database dan router lokal sungguhan. Dijalankan DI DALAM tinker:
//   php artisan tinker
//   include 'docs/postman/p022-check.php';
// Tidak memanggil Groq. Membuat satu akun sementara p022-check@example.test (dihapus di akhir, juga bila ada galat) dan
// mengubah sementara versi consent lewat config() (hanya di proses tinker ini). Mencetak PASS, FAIL, dan ringkasan.

use App\Actions\Relaxplan\GrantRelaxplanAiConsent;
use App\Http\Middleware\EnsureRelaxplanAiConsent;
use App\Models\User;
use App\Services\Relaxplan\RelaxplanConsentInfo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

$p022fail = 0;
$p022check = function (string $name, bool $ok) use (&$p022fail): void {
    echo ($ok ? 'PASS ' : 'FAIL ').$name."\n";
    if (! $ok) {
        $p022fail++;
    }
};

$p022user = null;
$p022version = (int) config('relaxboss.relaxplan_ai_consent_version');

try {
    // --- skema ---
    $p022check('skema: kolom relaxplan_ai_consent_at dan relaxplan_ai_consent_version ada di users', Schema::hasColumns('users', ['relaxplan_ai_consent_at', 'relaxplan_ai_consent_version']));
    $p022check('skema: kolom consent RelaxMate tetap ada (tidak disentuh)', Schema::hasColumns('users', ['ai_consent_at', 'ai_consent_version', 'ai_training_consent_choice', 'ai_training_consent_at', 'ai_training_consent_version']));

    // --- rute dan alias ---
    $router = app('router');
    $show = $router->getRoutes()->getByName('api.v1.relaxplan.consent.show');
    $store = $router->getRoutes()->getByName('api.v1.relaxplan.consent.store');
    $split = $router->getRoutes()->getByName('api.v1.relaxplan.split');
    $p022check('rute: GET api/v1/relaxplan/consent', $show !== null && $show->uri() === 'api/v1/relaxplan/consent' && in_array('GET', $show->methods(), true));
    $p022check('rute: POST api/v1/relaxplan/consent', $store !== null && $store->uri() === 'api/v1/relaxplan/consent' && in_array('POST', $store->methods(), true));
    foreach ([['consent.show', $show], ['consent.store', $store]] as [$label, $route]) {
        $mw = $route?->gatherMiddleware() ?? [];
        $p022check("rute {$label}: ability:relaxplan, api.verified, tanpa gerbang consent", in_array('ability:relaxplan', $mw, true) && in_array('api.verified', $mw, true) && ! in_array('relaxplan.consent', $mw, true) && ! in_array('ai.consent', $mw, true));
    }
    $splitMw = $split?->gatherMiddleware() ?? [];
    $p022check('rute split: relaxplan.consent dan limiter ada, ai.consent tidak lagi dipakai', in_array('relaxplan.consent', $splitMw, true) && in_array('throttle:relaxplan-split', $splitMw, true) && ! in_array('ai.consent', $splitMw, true));
    $p022check('alias middleware relaxplan.consent terdaftar', ($router->getMiddleware()['relaxplan.consent'] ?? null) === EnsureRelaxplanAiConsent::class);

    // --- config ---
    $p022check('config: versi consent Relaxplan >= 1 dan teks terisi', $p022version >= 1 && config('relaxboss.relaxplan_consent.title') !== '' && config('relaxboss.relaxplan_consent.text') !== '');

    // --- Action, model, dan database ---
    User::where('email', 'p022-check@example.test')->delete();
    $p022user = User::factory()->create(['email' => 'p022-check@example.test']);
    $info = app(RelaxplanConsentInfo::class);

    $p022check('awal: belum ada consent Relaxplan', $p022user->hasRelaxplanAiConsent() === false && $info->state($p022user)['granted'] === false && $info->state($p022user)['accepted_version'] === null);

    app(GrantRelaxplanAiConsent::class)->handle($p022user);
    $fresh = User::find($p022user->id);
    $p022check('setuju: tersimpan di database dengan versi terbaru', $fresh->hasRelaxplanAiConsent() === true && (int) $fresh->relaxplan_ai_consent_version === $p022version && $fresh->relaxplan_ai_consent_at !== null);
    $p022check('setuju: consent RelaxMate tetap kosong (terpisah, ADR-P16)', $fresh->ai_consent_at === null && $fresh->ai_consent_version === null && $fresh->ai_training_consent_choice === null && $fresh->hasCompletedAiConsent() === false);

    $firstAt = $fresh->relaxplan_ai_consent_at?->toIso8601String();
    $p022user->refresh();
    app(GrantRelaxplanAiConsent::class)->handle($p022user);
    $again = User::find($p022user->id);
    $p022check('idempoten: waktu persetujuan pertama dipertahankan', $again->relaxplan_ai_consent_at?->toIso8601String() === $firstAt);
    $p022check('state: granted true, versi diterima = versi wajib', $info->state($again) === ['granted' => true, 'accepted_version' => $p022version, 'required_version' => $p022version]);

    // --- versi naik ---
    config(['relaxboss.relaxplan_ai_consent_version' => $p022version + 1]);
    $p022check('versi naik: consent lama dianggap belum', User::find($p022user->id)->hasRelaxplanAiConsent() === false);
    $p022check('versi naik: state memuat versi diterima dan versi wajib', $info->state(User::find($p022user->id)) === ['granted' => false, 'accepted_version' => $p022version, 'required_version' => $p022version + 1]);
    $stale = User::find($p022user->id);
    app(GrantRelaxplanAiConsent::class)->handle($stale);
    $p022check('versi naik: setuju ulang mencatat versi baru', (int) User::find($p022user->id)->relaxplan_ai_consent_version === $p022version + 1);
    config(['relaxboss.relaxplan_ai_consent_version' => $p022version]);

    // --- middleware sungguhan ---
    $mwRun = function (?User $user): Response {
        $request = Request::create('/api/v1/relaxplan/split', 'POST');
        $request->setUserResolver(fn () => $user);

        return app(EnsureRelaxplanAiConsent::class)->handle($request, fn () => response()->json(['lanjut' => true]));
    };
    $none = User::factory()->create(['email' => 'p022-check-none@example.test']);
    $r = $mwRun($none);
    $p022check('middleware: tanpa consent = 403 consent_required', $r->getStatusCode() === 403 && ($r->getData(true)['error']['code'] ?? null) === 'consent_required');
    $r = $mwRun(User::find($p022user->id));
    $p022check('middleware: dengan consent = diteruskan', $r->getStatusCode() === 200 && ($r->getData(true)['lanjut'] ?? false) === true);
    $none->delete();

    // --- hapus akun ikut menghapus catatan (kolom ada di baris pengguna) ---
    $id = $p022user->id;
    $p022user->delete();
    $p022user = null;
    $p022check('hapus akun: baris pengguna dan catatan consent hilang', DB::table('users')->where('id', $id)->doesntExist());
} catch (Throwable $e) {
    echo 'FAIL galat tak terduga: '.get_class($e).': '.$e->getMessage()."\n";
    $p022fail++;
} finally {
    config(['relaxboss.relaxplan_ai_consent_version' => $p022version]);
    User::whereIn('email', ['p022-check@example.test', 'p022-check-none@example.test'])->delete();
}

echo $p022fail === 0 ? "\nSEMUA LULUS\n" : "\n{$p022fail} PEMERIKSAAN GAGAL\n";
