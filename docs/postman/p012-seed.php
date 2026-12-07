<?php

// TASK-P012: data uji untuk API-P001 dan API-P002. Dijalankan DI DALAM tinker: include 'docs/postman/p012-seed.php';
// Hanya akun @example.test (RULE-008). Aman dijalankan ulang: akun p012-* lama dihapus dulu (data Relaxplan-nya
// ikut terhapus lewat cascade).
//
// A, B : akun terverifikasi, masing-masing satu token Relaxplan (A juga satu token RelaxMate untuk uji 403).
// C    : email belum terverifikasi (uji 403 unverified).
// D    : akun khusus uji limiter relaxplan-sync, supaya A tidak ikut terbatasi.

use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

$old = User::where('email', 'like', 'p012-%@example.test')->pluck('id');
PersonalAccessToken::whereIn('tokenable_id', $old)->delete();
User::whereIn('id', $old)->delete();

$a = User::factory()->create(['email' => 'p012-a@example.test']);
$b = User::factory()->create(['email' => 'p012-b@example.test']);
$c = User::factory()->unverified()->create(['email' => 'p012-c@example.test']);
$d = User::factory()->create(['email' => 'p012-d@example.test']);

$relaxplan = fn (User $u) => $u->createToken('mobile-relaxplan-android', ['relaxplan'])->plainTextToken;
$relaxmate = fn (User $u) => $u->createToken('mobile-android', ['relaxmate'])->plainTextToken;

echo "\nSalin lima token ini ke Variables koleksi Postman (kolom Current value):\n";
echo 'tokenA  = '.$relaxplan($a)."\n";
echo 'tokenB  = '.$relaxplan($b)."\n";
echo 'tokenC  = '.$relaxplan($c)."\n";
echo 'tokenD  = '.$relaxplan($d)."\n";
echo 'tokenRm = '.$relaxmate($a)." (token RelaxMate milik A)\n";
echo 'Data Relaxplan awal A: '.\Illuminate\Support\Facades\DB::table('relaxplan_categories')->where('user_id', $a->id)->count()." kategori (harus 0; bawaan dibuat pada pull pertama)\n";
