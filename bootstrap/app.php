<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use App\Support\ApiExceptionRenderer;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Global (bukan grup web) agar halaman 404 ikut mendapat header keamanan.
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        // Pengaman produksi (RULE-048): 503 bila konfigurasi produksi tidak aman. Setelah SecurityHeaders agar 503 tetap bersih.
        $middleware->append(\App\Http\Middleware\EnsureProductionSafe::class);

        $middleware->alias([
            'active' => \App\Http\Middleware\EnsureUserIsActive::class,
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
            'ai.consent' => \App\Http\Middleware\EnsureAiConsent::class,
            // Consent AI Relaxplan (ADR-P16, TASK-P022): hanya untuk rute `/relaxplan/*` yang memakai AI.
            'relaxplan.consent' => \App\Http\Middleware\EnsureRelaxplanAiConsent::class,
            // Varian API dari `verified`: 403 `unverified` dalam amplop galat seragam (TASK-M014).
            // Varian API dari `active`: mencabut token dan 403 `account_inactive` (TASK-M016).
            'api.active' => \App\Http\Middleware\EnsureApiUserIsActive::class,
            'api.verified' => \App\Http\Middleware\EnsureEmailVerifiedApi::class,
            // Aplikasi mobile pemanggil dari `X-App-Id` pada rute penerbit token (ADR-P02, TASK-P011).
            'mobile.app' => \App\Http\Middleware\ResolveMobileApp::class,
            // Kemampuan token Sanctum: `ability:a,b` lolos bila token punya salah satunya; selain itu 403 `forbidden`.
            'ability' => \Laravel\Sanctum\Http\Middleware\CheckForAnyAbility::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
        ]);

        // Path tertulis (bukan route()) karena /masuk baru dibuat di TASK-005.
        $middleware->redirectGuestsTo('/masuk');
        $middleware->redirectUsersTo('/dashboard');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Galat di bawah /api/* memakai amplop { "error": {...} } (Architecture-M bagian 5).
        ApiExceptionRenderer::register($exceptions);
    })->create();
