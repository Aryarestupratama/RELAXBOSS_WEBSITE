<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use App\Contracts\ChatCompletionClient;
use App\Models\Assessment;
use App\Support\ApiError;
use App\Services\Ai\GroqClient;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Semua panggilan AI lewat kontrak ini (RULE-030).
        $this->app->bind(ChatCompletionClient::class, GroqClient::class);
    }

    public function boot(): void
    {
        // Masa berlaku tautan dari config produk (RULE-026).
        config()->set('auth.verification.expire', (int) config('relaxboss.auth.verification_expire_minutes'));
        config()->set('auth.passwords.users.expire', (int) config('relaxboss.auth.reset_expire_minutes'));

        // Masa berlaku token mobile dari config produk, dalam menit (RULE-026, Architecture-M bagian 7).
        config()->set('sanctum.expiration', (int) config('relaxboss.mobile.token_expiration_days') * 24 * 60);

        // Email verifikasi yang dipicu API mobile memakai rute tanpa login (OQ-MA2): pengguna membukanya di
        // peramban HP tanpa sesi. Alur web tetap memakai rute `verification.verify` (wajib login).
        VerifyEmail::createUrlUsing(function (object $notifiable): string {
            $route = request()->is('api/*') ? 'verification.verify.guest' : 'verification.verify';

            return URL::temporarySignedRoute(
                $route,
                Carbon::now()->addMinutes((int) config('auth.verification.expire', 60)),
                [
                    'id' => $notifiable->getKey(),
                    'hash' => sha1($notifiable->getEmailForVerification()),
                ],
            );
        });

        // Teks email mengikuti bank teks Design (RULE-054).
        VerifyEmail::toMailUsing(function (object $notifiable, string $url): MailMessage {
            $minutes = (int) config('relaxboss.auth.verification_expire_minutes');

            return (new MailMessage)
                ->subject('Verifikasi email RelaxBoss')
                ->greeting('Halo!')
                ->line('Terima kasih sudah mendaftar di RelaxBoss. Tekan tombol di bawah untuk memverifikasi emailmu.')
                ->action('Verifikasi email', $url)
                ->line("Tautan ini berlaku {$minutes} menit.")
                ->line('Kalau kamu tidak merasa mendaftar, abaikan saja email ini.')
                ->salutation('Salam tenang, RelaxBoss');
        });

        ResetPassword::toMailUsing(function (object $notifiable, string $token): MailMessage {
            $minutes = (int) config('relaxboss.auth.reset_expire_minutes');
            $url = route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);

            return (new MailMessage)
                ->subject('Atur ulang kata sandi RelaxBoss')
                ->greeting('Halo!')
                ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akunmu.')
                ->action('Atur ulang kata sandi', $url)
                ->line("Tautan ini berlaku {$minutes} menit.")
                ->line('Kalau kamu tidak memintanya, abaikan saja email ini. Kata sandimu tidak berubah.')
                ->salutation('Salam tenang, RelaxBoss');
        });

        // `{activeAssessment}` di area aplikasi hanya Asesmen aktif, dicari lewat slug (API-008: 404 bila nonaktif).
        // Di produksi Instrumen contoh `demo-` ikut 404 (RULE-008, RULE-048).
        Route::bind('activeAssessment', function (string $value): Assessment {
            return Assessment::query()->publiclyListed()->where('slug', $value)->firstOrFail();
        });

        // API-001: batas pendaftaran per IP, dikembalikan sebagai galat form `register`.
        RateLimiter::for('register', function (Request $request): Limit {
            return Limit::perMinute((int) config('relaxboss.auth.register_per_minute'))
                ->by((string) $request->ip())
                ->response(function (Request $request, array $headers) {
                    $seconds = (int) ($headers['Retry-After'] ?? 60);

                    return redirect()->route('register')->withErrors([
                        'register' => "Terlalu banyak percobaan mendaftar. Coba lagi dalam {$seconds} detik.",
                    ]);
                });
        });

        // API-M001 (RULE-044): batas pendaftaran per IP, dikembalikan sebagai JSON `rate_limited`.
        RateLimiter::for('api-register', function (Request $request): Limit {
            return Limit::perMinute((int) config('relaxboss.auth.register_per_minute'))
                ->by((string) $request->ip())
                ->response(fn (Request $request, array $headers) => ApiError::rateLimited($headers, 'Terlalu banyak percobaan mendaftar.'));
        });

        // API-M002, API-M004 (RULE-044): batas kasar per IP untuk rute tamu. Batas per akun+IP tetap di Action login.
        RateLimiter::for('api-guest', function (Request $request): Limit {
            return Limit::perMinute((int) config('relaxboss.mobile.guest_per_minute'))
                ->by((string) $request->ip())
                ->response(fn (Request $request, array $headers) => ApiError::rateLimited($headers, 'Terlalu banyak percobaan.'));
        });

        // API-M007 (RULE-044): batas per IP untuk rute publik. Longgar karena satu IP (mis. jaringan kampus) dipakai banyak pengguna.
        RateLimiter::for('api-public', function (Request $request): Limit {
            return Limit::perMinute((int) config('relaxboss.mobile.public_per_minute'))
                ->by((string) $request->ip())
                ->response(fn (Request $request, array $headers) => ApiError::rateLimited($headers, 'Terlalu banyak permintaan.'));
        });

        // API-M006, M008 s.d. M011 (RULE-044): batas per pengguna untuk rute bertoken yang ringan.
        RateLimiter::for('api-user', function (Request $request): Limit {
            return Limit::perMinute((int) config('relaxboss.mobile.user_per_minute'))
                ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip()))
                ->response(fn (Request $request, array $headers) => ApiError::rateLimited($headers, 'Terlalu banyak permintaan.'));
        });

        // API-P002 (RULE-044): batas kirim antrean sinkron Relaxplan per pengguna. Pull memakai `api-user`.
        RateLimiter::for('relaxplan-sync', function (Request $request): Limit {
            return Limit::perMinute((int) config('relaxboss.relaxplan.sync.push_per_minute'))
                ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip()))
                ->response(fn (Request $request, array $headers) => ApiError::rateLimited($headers, 'Terlalu banyak sinkron.'));
        });

        // API-P004 (RULE-044): batas unggah lampiran per menit per pengguna. Unduh dan hapus memakai `api-user`.
        RateLimiter::for('relaxplan-upload', function (Request $request): Limit {
            return Limit::perMinute((int) config('relaxboss.relaxplan.attachment_uploads_per_minute'))
                ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip()))
                ->response(fn (Request $request, array $headers) => ApiError::rateLimited($headers, 'Terlalu banyak unggahan. Coba lagi sebentar.'));
        });

        // API-P003 (RULE-044): batas Bagi dengan AI per menit per pengguna. Kuota harian ada di Action `SplitTask`.
        // Kode `busy` (bukan `rate_limited`) agar klien menampilkan "tunggu sebentar", bukan "jatah habis" (`daily_limit`).
        RateLimiter::for('relaxplan-split', function (Request $request): Limit {
            return Limit::perMinute((int) config('relaxboss.relaxplan.split_per_minute'))
                ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip()))
                ->response(function (Request $request, array $headers) {
                    $seconds = max(1, (int) ($headers['Retry-After'] ?? 60));

                    return ApiError::response(
                        'busy',
                        "Bagi dengan AI sedang dipakai terlalu sering. Coba lagi dalam {$seconds} detik.",
                        429,
                        ['Retry-After' => $seconds],
                    );
                });
        });

        // API-015 (RULE-044): batas pesan per menit per pengguna. Respons JSON karena chat memakai fetch.
        RateLimiter::for('chat', function (Request $request): Limit {
            return Limit::perMinute((int) config('relaxboss.limits.chat_per_minute'))
                ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip()))
                ->response(function (Request $request, array $headers) {
                    $seconds = (int) ($headers['Retry-After'] ?? 60);

                    return response()->json(['error' => [
                        'code' => 'rate_limited',
                        'message' => "Terlalu banyak pesan. Coba lagi dalam {$seconds} detik.",
                    ]], 429, $headers);
                });
        });

        // API-M018 (RULE-044): batas entri mood per menit per pengguna untuk mobile, dikembalikan sebagai JSON `rate_limited`.
        RateLimiter::for('api-mood', function (Request $request): Limit {
            return Limit::perMinute((int) config('relaxboss.limits.mood_per_minute'))
                ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip()))
                ->response(fn (Request $request, array $headers) => ApiError::rateLimited($headers, 'Terlalu banyak percobaan.'));
        });

        // API-011 (RULE-044): batas entri mood per menit per pengguna, dikembalikan sebagai galat form `mood`.
        RateLimiter::for('mood', function (Request $request): Limit {
            return Limit::perMinute((int) config('relaxboss.limits.mood_per_minute'))
                ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip()))
                ->response(function (Request $request, array $headers) {
                    $seconds = (int) ($headers['Retry-After'] ?? 60);

                    return redirect()->route('app.mood.index')->withErrors([
                        'mood' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
                    ]);
                });
        });
    }
}
