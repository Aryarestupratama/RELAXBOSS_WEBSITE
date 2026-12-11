<?php

// TASK-P022: data uji untuk API-P010 (GET dan POST /relaxplan/consent) dan gerbang consent di POST /relaxplan/split.
// Dijalankan DI DALAM tinker:
//   php artisan tinker
//   include 'docs/postman/p022-seed.php';
// Hanya akun @example.test (RULE-008). Aman dijalankan ulang: akun p022-* lama dihapus dulu. Tidak memanggil Groq.
//
//   a  : terverifikasi, belum ada consent apa pun (token Relaxplan: tokenA)
//   r  : terverifikasi, consent RelaxMate LENGKAP (AI dan pelatihan), TANPA consent Relaxplan (tokenR, token Relaxplan;
//        tokenRm, token RelaxMate). Membuktikan consent RelaxMate tidak berlaku untuk Relaxplan (ADR-P16)
//   c  : email belum terverifikasi (tokenC)

use App\Actions\Consent\GrantAiConsent;
use App\Actions\Consent\RecordTrainingConsent;
use App\Enums\TrainingConsentChoice;
use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

$old = User::where('email', 'like', 'p022-%@example.test')->pluck('id');
PersonalAccessToken::whereIn('tokenable_id', $old)->delete();
User::whereIn('id', $old)->delete();

$a = User::factory()->create(['email' => 'p022-a@example.test']);
$r = User::factory()->create(['email' => 'p022-r@example.test']);
app(GrantAiConsent::class)->handle($r);
app(RecordTrainingConsent::class)->handle($r, TrainingConsentChoice::Denied);
$c = User::factory()->unverified()->create(['email' => 'p022-c@example.test']);

$relaxplan = fn (User $u) => $u->createToken('mobile-relaxplan-android', ['relaxplan'])->plainTextToken;
$relaxmate = fn (User $u) => $u->createToken('mobile-android', ['relaxmate'])->plainTextToken;

echo "\nSalin nilai ini ke Variables koleksi Postman (kolom Current value):\n";
echo 'tokenA  = '.$relaxplan($a)." (belum ada consent)\n";
echo 'tokenR  = '.$relaxplan($r)." (token Relaxplan, consent RelaxMate lengkap, tanpa consent Relaxplan)\n";
echo 'tokenRm = '.$relaxmate($r)." (token RelaxMate milik r)\n";
echo 'tokenC  = '.$relaxplan($c)." (email belum terverifikasi)\n";
echo "\nTunggu 1 menit sebelum menjalankan koleksi lagi (batas per menit split).\n";
