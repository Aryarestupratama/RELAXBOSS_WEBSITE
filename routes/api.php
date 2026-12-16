<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AiConsentController;
use App\Http\Controllers\Api\V1\Auth as ApiAuth;
use App\Http\Controllers\Api\V1\Chat as ApiChat;
use App\Http\Controllers\Api\V1\ConfigController;
use App\Http\Controllers\Api\V1\ConsentController;
use App\Http\Controllers\Api\V1\CrisisContactsController;
use App\Http\Controllers\Api\V1\DeleteAccountController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MoodEntryController;
use App\Http\Controllers\Api\V1\MoodEntryDestroyController;
use App\Http\Controllers\Api\V1\MoodEntryIndexController;
use App\Http\Controllers\Api\V1\MoodEntryUpdateController;
use App\Http\Controllers\Api\V1\MoodJournalController;
use App\Http\Controllers\Api\V1\Relaxplan as ApiRelaxplan;
use App\Http\Controllers\Api\V1\TrainingConsentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API mobile `/api/v1` (Architecture-M bagian 5)
|--------------------------------------------------------------------------
| Stateless, token Sanctum (ADR-M02). Controller ada di app/Http/Controllers/Api/V1,
| tipis, dengan FormRequest dan API Resource. Prefix `/api` dari bootstrap/app.php.
| Endpoint ditambahkan pada task fiturnya: ringkasan (TASK-M014, selesai), chat (TASK-M015),
| hapus akun (TASK-M016), Mood Entry (TASK-M028), deret mood (TASK-M077), buku harian (TASK-M078).
*/
Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Auth (TASK-M013). Batas per akun+IP untuk login ada di Action `LoginUser`.
    Route::prefix('auth')->name('auth.')->group(function (): void {
        Route::post('register', ApiAuth\RegisterController::class)
            ->middleware(['throttle:api-register', 'mobile.app'])
            ->name('register');
        Route::post('login', ApiAuth\LoginController::class)
            ->middleware(['throttle:api-guest', 'mobile.app'])
            ->name('login');
        Route::post('forgot-password', ApiAuth\ForgotPasswordController::class)
            ->middleware('throttle:api-guest')
            ->name('forgot');

        // Kemampuan token (ADR-P02, TASK-P011): keluar dan kirim ulang verifikasi dipakai kedua aplikasi.
        Route::middleware(['auth:sanctum', 'ability:relaxmate,relaxplan'])->group(function (): void {
            Route::post('logout', ApiAuth\LogoutController::class)->name('logout');
            Route::post('resend-verification', ApiAuth\ResendVerificationController::class)->name('resend');
        });
    });

    // Konfigurasi publik (API-M007, TASK-M014): dibaca saat aplikasi dibuka, tanpa token.
    Route::get('config', ConfigController::class)
        ->middleware('throttle:api-public')
        ->name('config');

    // Ringkasan akun, consent, dan kontak bantuan (API-M006, M008 s.d. M011, TASK-M014).
    // `api.active` (TASK-M016): akun nonaktif dijawab 403 `account_inactive` dan token-nya dicabut.
    Route::middleware(['auth:sanctum', 'api.active', 'throttle:api-user'])->group(function (): void {
        // Rute akun bersama: token dengan kemampuan `relaxmate` atau `relaxplan` (ADR-P02, TASK-P011).
        // Rute lain di grup ini hanya `relaxmate`; rute `/relaxplan/*` nanti memakai `ability:relaxplan`.
        Route::get('me', MeController::class)->middleware('ability:relaxmate,relaxplan')->name('me');
        Route::get('consent', ConsentController::class)->middleware('ability:relaxmate,relaxplan')->name('consent');
        Route::get('crisis-contacts', CrisisContactsController::class)
            ->middleware('ability:relaxmate,relaxplan')
            ->name('crisis-contacts');

        // Hapus akun (API-M017, TASK-M016): konfirmasi kata sandi di Action. Sengaja tanpa `api.verified`
        // agar pengguna yang salah mengetik email tetap bisa menghapus datanya.
        Route::delete('account', DeleteAccountController::class)
            ->middleware('ability:relaxmate,relaxplan')
            ->name('account.destroy');

        // Aksi tulis butuh email terverifikasi (403 `unverified`).
        Route::middleware(['ability:relaxmate', 'api.verified'])->group(function (): void {
            Route::post('relaxmate/consent', AiConsentController::class)->name('relaxmate.consent');
            Route::post('account/training-consent', TrainingConsentController::class)->name('account.training-consent');

            // Mood Entry dari Cek Rasa (API-M018, TASK-M028, OQ-M3): Action sama dengan web, batas harian di Action,
            // batas per menit lewat limiter `api-mood`. Tanpa `ai.consent`: Mood Tracker di web juga tidak memintanya.
            Route::post('mood-entries', MoodEntryController::class)
                ->middleware('throttle:api-mood')
                ->name('mood-entries.store');

            // Deret mood 7 atau 30 hari untuk grafik (API-M019, TASK-M077, FR-M030): hanya baca, milik pemilik token,
            // memakai `api-user` dari grup induk. Tanpa `ai.consent`. Catatan (`note`) tidak pernah dikirim.
            Route::get('mood-entries', MoodEntryIndexController::class)->name('mood-entries.index');

            // Buku harian (API-M020 sampai M022, TASK-M078): baca catatan, ubah, dan hapus Mood Entry milik sendiri.
            // Entri dicari lewat relasi pemilik (RULE-033); milik orang lain atau tidak ada = 404. Ubah memakai limiter
            // `api-mood`; baca dan hapus memakai `api-user` dari grup induk. Tanpa `ai.consent`. Catatan tidak masuk log (RULE-040).
            Route::get('mood-journal', MoodJournalController::class)->name('mood-journal.index');
            Route::patch('mood-entries/{entry}', MoodEntryUpdateController::class)
                ->whereNumber('entry')
                ->middleware('throttle:api-mood')
                ->name('mood-entries.update');
            Route::delete('mood-entries/{entry}', MoodEntryDestroyController::class)
                ->whereNumber('entry')
                ->name('mood-entries.destroy');
        });

        // Relaxplan (API-P001, P002, TASK-P012): hanya token berkemampuan `relaxplan` dengan email terverifikasi.
        // Kirim antrean memakai limiter `relaxplan-sync` (30/menit); tarik perubahan memakai `api-user` dari grup induk.
        // Sinkron tidak memanggil AI, jadi tanpa `ai.consent`; hanya `split` yang memakainya. Isi tugas tidak masuk log (RULE-040).
        Route::middleware(['ability:relaxplan', 'api.verified'])->prefix('relaxplan')->name('relaxplan.')->group(function (): void {
            Route::get('sync/pull', ApiRelaxplan\SyncPullController::class)->name('sync.pull');
            Route::post('sync/push', ApiRelaxplan\SyncPushController::class)
                ->middleware('throttle:relaxplan-sync')
                ->name('sync.push');

            // Consent AI Relaxplan (API-P010, TASK-P022, ADR-P16): terpisah dari consent RelaxMate, tanpa pilihan pelatihan
            // (OQ-P13). Baca teks, versi, dan status; catat persetujuan (idempoten). Memakai `api-user` dari grup induk.
            Route::get('consent', ApiRelaxplan\ConsentShowController::class)->name('consent.show');
            Route::post('consent', ApiRelaxplan\ConsentStoreController::class)->name('consent.store');

            // Lampiran berkas (API-P004 sampai P006, P011; TASK-P099): hanya milik sendiri. Unggah dibatasi limiter
            // `relaxplan-upload`; kuota, unduh, dan hapus memakai `api-user`. Tautan lampiran lewat sinkron (`link`).
            Route::get('attachments/quota', [ApiRelaxplan\AttachmentController::class, 'quota'])->name('attachments.quota');
            Route::post('attachments', [ApiRelaxplan\AttachmentController::class, 'store'])
                ->middleware('throttle:relaxplan-upload')
                ->name('attachments.store');
            Route::get('attachments/{attachment}', [ApiRelaxplan\AttachmentController::class, 'show'])
                ->whereUuid('attachment')
                ->name('attachments.show');
            Route::delete('attachments/{attachment}', [ApiRelaxplan\AttachmentController::class, 'destroy'])
                ->whereUuid('attachment')
                ->name('attachments.destroy');

            // Bagi dengan AI (API-P003, TASK-P013): usulan pembagian tugas per hari; tidak membuat tugas dan tidak menyimpan isi.
            // `relaxplan.consent` (TASK-P022) menahan sampai consent AI Relaxplan versi terbaru disetujui (403 `consent_required`);
            // menggantikan penahan sementara `ai.consent` milik RelaxMate (OQ-P31). Batas per menit: limiter `relaxplan-split`
            // (kode `busy`); kuota harian dan teks cadangan ada di Action `SplitTask`.
            Route::post('split', ApiRelaxplan\SplitController::class)
                ->middleware(['relaxplan.consent', 'throttle:relaxplan-split'])
                ->name('split');
        });

        // Chat (API-M012, M013, M015, M016, TASK-M015): email terverifikasi, consent AI lengkap, akun milik sendiri.
        // Kirim pesan memakai limiter `chat` (5/menit) selain batas harian di Action; rute baca memakai `api-user`.
        Route::middleware(['ability:relaxmate', 'api.verified', 'ai.consent'])->prefix('relaxmate')->name('relaxmate.')->group(function (): void {
            Route::get('today', ApiChat\TodayController::class)->name('today');
            Route::get('days', ApiChat\DaysController::class)->name('days');
            Route::get('conversations/{conversation}/messages', ApiChat\MessagesController::class)
                ->whereUuid('conversation')
                ->name('messages.index');
            Route::post('conversations/{conversation}/messages', ApiChat\SendMessageController::class)
                ->whereUuid('conversation')
                ->middleware('throttle:chat')
                ->name('messages.store');
        });
    });
});
