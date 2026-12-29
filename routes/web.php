<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\ArticleController as AdminArticleController;
use App\Http\Controllers\Admin\AssessmentController as AdminAssessmentController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ExportController as AdminExportController;
use App\Http\Controllers\Admin\MonitoringController as AdminMonitoringController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\App\AccountController;
use App\Http\Controllers\App\AiConsentController;
use App\Http\Controllers\App\AssessmentController;
use App\Http\Controllers\App\AttemptRecommendationController;
use App\Http\Controllers\App\AvatarController;
use App\Http\Controllers\App\ChatMessageController;
use App\Http\Controllers\App\AttemptController;
use App\Http\Controllers\App\DashboardController;
use App\Http\Controllers\App\MoodController;
use App\Http\Controllers\App\MoodJournalController;
use App\Http\Controllers\App\NotificationController;
use App\Http\Controllers\App\NotificationPreferenceController;
use App\Http\Controllers\App\ProfileController;
use App\Http\Controllers\App\RelaxMateController;
use App\Http\Controllers\App\TrainingConsentController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\GuestEmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

// Dashboard. Path tetap /dashboard (redirect login dan verifikasi memakainya).
Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified', 'active'])
    ->name('dashboard');

// Area aplikasi (login, terverifikasi, aktif). Asesmen yang nonaktif atau tidak ada menghasilkan 404.
Route::middleware(['auth', 'verified', 'active'])->prefix('app')->name('app.')->group(function (): void {
    Route::get('/asesmen', [AssessmentController::class, 'index'])->name('assessments.index');
    Route::get('/asesmen/{activeAssessment}', [AssessmentController::class, 'show'])->name('assessments.show');
    Route::get('/asesmen/{activeAssessment}/kerjakan', [AssessmentController::class, 'work'])->name('assessments.work');
    Route::post('/asesmen/{activeAssessment}/hasil', [AssessmentController::class, 'store'])->name('assessments.store');
    // Hasil dan riwayat. Selalu lewat relasi pemilik.
    Route::get('/riwayat', [AttemptController::class, 'index'])->name('attempts.index');
    Route::get('/riwayat/{attempt}', [AttemptController::class, 'show'])
        ->whereNumber('attempt')
        ->name('attempts.show');
    Route::post('/riwayat/{attempt}/konteks', [AttemptController::class, 'storeContext'])
        ->whereNumber('attempt')
        ->name('attempts.context');
    // Rekomendasi AI: butuh consent AI; JSON; hasil milik sendiri.
    Route::post('/riwayat/{attempt}/rekomendasi', [AttemptRecommendationController::class, 'store'])
        ->whereNumber('attempt')
        ->middleware('ai.consent')
        ->name('attempts.recommendation');
    // Mood Tracker. Entri selalu lewat relasi pemilik.
    Route::get('/mood', [MoodController::class, 'index'])->name('mood.index');
    // Ruang tulis: halaman menulis catatan; menyimpan lewat POST /mood yang sama.
    Route::get('/mood/tulis', [MoodController::class, 'write'])->name('mood.write');
    // Buku harian: baca, ubah (Ruang tulis mode ubah), dan hapus catatan. Entri dicari lewat relasi pemilik.
    Route::get('/mood/buku', [MoodJournalController::class, 'index'])->name('mood.journal');
    Route::get('/mood/{entry}/ubah', [MoodJournalController::class, 'edit'])->whereNumber('entry')->name('mood.entries.edit');
    Route::patch('/mood/{entry}', [MoodJournalController::class, 'update'])
        ->whereNumber('entry')
        ->middleware('throttle:mood')
        ->name('mood.entries.update');
    Route::delete('/mood/{entry}', [MoodJournalController::class, 'destroy'])->whereNumber('entry')->name('mood.entries.destroy');
    Route::post('/mood', [MoodController::class, 'store'])
        ->middleware('throttle:mood')
        ->name('mood.store');
    // Persetujuan AI dan persetujuan pelatihan (juga dipakai halaman Akun).
    Route::post('/relaxmate/consent', AiConsentController::class)->name('relaxmate.consent');
    // RelaxMate. Halaman GET terbuka tanpa consent agar ConsentDialog tampil; aksi AI butuh `ai.consent`.
    // Percakapan selalu dicari lewat relasi pemilik; {conversation} adalah UUID.
    Route::get('/relaxmate', [RelaxMateController::class, 'index'])->name('relaxmate.index');
    Route::post('/relaxmate/percakapan', [RelaxMateController::class, 'store'])
        ->middleware('ai.consent')
        ->name('relaxmate.store');
    Route::get('/relaxmate/{conversation}', [RelaxMateController::class, 'show'])
        ->whereUuid('conversation')
        ->name('relaxmate.show');
    Route::post('/relaxmate/{conversation}/pesan', [ChatMessageController::class, 'store'])
        ->whereUuid('conversation')
        ->middleware(['ai.consent', 'throttle:chat'])
        ->name('relaxmate.messages.store');
    // Notifikasi dalam aplikasi. Dihitung saat dibuka, tanpa tabel notifikasi.
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/tutup', [NotificationController::class, 'dismiss'])
        ->middleware('throttle:30,1')
        ->name('notifications.dismiss');
    Route::post('/notifikasi/dibaca', [NotificationController::class, 'markRead'])
        ->middleware('throttle:30,1')
        ->name('notifications.read');
    Route::patch('/akun/notifikasi', [NotificationPreferenceController::class, 'update'])
        ->middleware('throttle:30,1')
        ->name('account.notifications.update');
    Route::post('/akun/persetujuan-pelatihan', TrainingConsentController::class)->name('account.training-consent');
    // Akun. Hapus akun meminta kata sandi; Action membatasi percobaan dan menolak admin terakhir.
    Route::get('/akun', [AccountController::class, 'show'])->name('account.show');
    Route::delete('/akun', [AccountController::class, 'destroy'])->name('account.destroy');
    // Ubah profil, ganti kata sandi, dan foto profil. Selalu milik pengguna yang masuk.
    Route::patch('/akun/profil', [ProfileController::class, 'update'])->name('account.profile.update');
    Route::put('/akun/sandi', [ProfileController::class, 'updatePassword'])->name('account.password.update');
    Route::get('/akun/foto', [AvatarController::class, 'show'])->name('account.avatar.show');
    Route::post('/akun/foto', [AvatarController::class, 'store'])->middleware('throttle:10,1')->name('account.avatar.store');
    Route::delete('/akun/foto', [AvatarController::class, 'destroy'])->name('account.avatar.destroy');
});

// Area admin. Middleware `admin` menolak non-admin dengan 403.
Route::middleware(['auth', 'verified', 'active', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    // Kelola Instrumen. Tanpa hapus: Instrumen dinonaktifkan, bukan dihapus.
    Route::get('/asesmen', [AdminAssessmentController::class, 'index'])->name('assessments.index');
    Route::get('/asesmen/baru', [AdminAssessmentController::class, 'create'])->name('assessments.create');
    Route::post('/asesmen', [AdminAssessmentController::class, 'store'])->name('assessments.store');
    Route::get('/asesmen/{assessment}/ubah', [AdminAssessmentController::class, 'edit'])
        ->whereNumber('assessment')
        ->name('assessments.edit');
    Route::put('/asesmen/{assessment}', [AdminAssessmentController::class, 'update'])
        ->whereNumber('assessment')
        ->name('assessments.update');
    // Kelola artikel edukasi. Konten publik; tanpa hapus (kembalikan ke draf).
    Route::get('/artikel', [AdminArticleController::class, 'index'])->name('articles.index');
    Route::get('/artikel/baru', [AdminArticleController::class, 'create'])->name('articles.create');
    Route::post('/artikel', [AdminArticleController::class, 'store'])->name('articles.store');
    Route::post('/artikel/pratinjau', [AdminArticleController::class, 'preview'])
        ->middleware('throttle:60,1')
        ->name('articles.preview');
    Route::get('/artikel/{article}/ubah', [AdminArticleController::class, 'edit'])
        ->whereNumber('article')
        ->name('articles.edit');
    Route::put('/artikel/{article}', [AdminArticleController::class, 'update'])
        ->whereNumber('article')
        ->name('articles.update');
    // Kelola pengumuman pembaruan website. Konten global tanpa data pengguna; tanpa hapus (kembalikan ke draf).
    Route::get('/pengumuman', [AdminAnnouncementController::class, 'index'])->name('announcements.index');
    Route::get('/pengumuman/baru', [AdminAnnouncementController::class, 'create'])->name('announcements.create');
    Route::post('/pengumuman', [AdminAnnouncementController::class, 'store'])->name('announcements.store');
    Route::post('/pengumuman/pratinjau', [AdminAnnouncementController::class, 'preview'])
        ->middleware('throttle:60,1')
        ->name('announcements.preview');
    Route::get('/pengumuman/{announcement}/ubah', [AdminAnnouncementController::class, 'edit'])
        ->whereNumber('announcement')
        ->name('announcements.edit');
    Route::put('/pengumuman/{announcement}', [AdminAnnouncementController::class, 'update'])
        ->whereNumber('announcement')
        ->name('announcements.update');
    // Daftar Pengguna terbatas dan nonaktifkan akun. Tanpa hapus dan tanpa detail pengguna.
    Route::get('/pengguna', [AdminUserController::class, 'index'])->name('users.index');
    Route::post('/pengguna/admin', [AdminUserController::class, 'storeAdmin'])
        ->middleware('throttle:10,1')
        ->name('users.store-admin');
    Route::patch('/pengguna/{user}/status', [AdminUserController::class, 'updateStatus'])
        ->whereNumber('user')
        ->name('users.status');
    // Monitoring tanpa identitas. Hanya GET, kecuali unduhan ekspor. Halaman detail mencatat `admin_access_logs`.
    Route::prefix('monitoring')->name('monitoring.')->group(function (): void {
        Route::get('/', [AdminMonitoringController::class, 'index'])->name('index');
        Route::get('/chat', [AdminMonitoringController::class, 'chatIndex'])->name('chat.index');
        Route::get('/chat/{conversation}', [AdminMonitoringController::class, 'chatShow'])
            ->whereUuid('conversation')
            ->name('chat.show');
        Route::get('/asesmen', [AdminMonitoringController::class, 'attemptIndex'])->name('assessments.index');
        Route::get('/asesmen/{attempt}', [AdminMonitoringController::class, 'attemptShow'])
            ->whereNumber('attempt')
            ->name('assessments.show');
        // Ekspor Excel dataset AI: hanya pengguna yang menyetujui, tanpa identitas, tercatat di `admin_access_logs`.
        Route::get('/ekspor', [AdminExportController::class, 'show'])->name('export.show');
        Route::post('/ekspor', [AdminExportController::class, 'download'])
            ->middleware('throttle:6,1')
            ->name('export.download');
    });
});

// Tamu. Nama route berikut dipakai framework (jangan diubah): login, password.*, logout.
Route::middleware('guest')->group(function (): void {
    Route::get('/daftar', [RegisterController::class, 'create'])->name('register');
    Route::post('/daftar', [RegisterController::class, 'store'])
        ->middleware('throttle:register')
        ->name('register.store');

    Route::get('/masuk', [LoginController::class, 'create'])->name('login');
    Route::post('/masuk', [LoginController::class, 'store'])->name('login.store');

    Route::get('/lupa-sandi', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/lupa-sandi', [PasswordResetLinkController::class, 'store'])->name('password.email');

    Route::get('/reset-sandi/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-sandi', [NewPasswordController::class, 'store'])->name('password.store');
});

// Login. /keluar sengaja tanpa middleware `active` agar akun nonaktif tetap bisa keluar.
Route::middleware('auth')->group(function (): void {
    Route::post('/keluar', LogoutController::class)->name('logout');

    Route::get('/verifikasi-email', [EmailVerificationController::class, 'notice'])
        ->name('verification.notice');
    Route::get('/verifikasi-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('signed')
        ->name('verification.verify');
    Route::post('/verifikasi-email/kirim-ulang', [EmailVerificationController::class, 'send'])
        ->name('verification.send');
});

// Tautan verifikasi dari email yang dipicu API mobile: bertanda tangan, tanpa sesi login.
// Tautan dari alur web tetap memakai `verification.verify` di atas (wajib login).
Route::get('/verifikasi-email/tautan/{id}/{hash}', [GuestEmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:20,1'])
    ->whereNumber('id')
    ->name('verification.verify.guest');

require __DIR__.'/public.php';
