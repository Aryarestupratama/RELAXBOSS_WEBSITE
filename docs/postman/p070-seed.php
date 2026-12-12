<?php

// TASK-P070: data uji untuk koleksi Relaxplan-P070. Dijalankan DI DALAM tinker: include 'docs/postman/p070-seed.php';
// Hanya akun @example.test (RULE-008). Aman dijalankan ulang: akun p070-* lama dihapus dulu (data Relaxplan-nya
// ikut terhapus lewat cascade).
//
// A, B : akun terverifikasi, masing-masing satu token Relaxplan.

use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

$old = User::where('email', 'like', 'p070-%@example.test')->pluck('id');
PersonalAccessToken::whereIn('tokenable_id', $old)->delete();
User::whereIn('id', $old)->delete();

$a = User::factory()->create(['email' => 'p070-a@example.test']);
$b = User::factory()->create(['email' => 'p070-b@example.test']);

$relaxplan = fn (User $u) => $u->createToken('mobile-relaxplan-android', ['relaxplan'])->plainTextToken;

echo "\nSalin dua token ini ke Variables koleksi Postman (kolom Current value):\n";
echo 'tokenA = '.$relaxplan($a)."\n";
echo 'tokenB = '.$relaxplan($b)."\n";
echo "Data Relaxplan awal A dan B kosong; kategori bawaan dibuat pada pull pertama.\n";
