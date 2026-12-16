<?php

// TASK-P099: data uji untuk koleksi Relaxplan-P099. Dijalankan DI DALAM tinker: include 'docs/postman/p099-seed.php';
// Hanya akun @example.test (RULE-008). Aman dijalankan ulang: akun p099-* lama dihapus dulu (data Relaxplan dan
// barisnya ikut terhapus lewat cascade; berkasnya dibuang lewat ManageAttachments::purgeUserFiles).
//
// A, B : akun terverifikasi, masing-masing satu token Relaxplan.

use App\Actions\Relaxplan\ManageAttachments;
use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

$old = User::where('email', 'like', 'p099-%@example.test')->pluck('id');
foreach ($old as $oldId) {
    app(ManageAttachments::class)->purgeUserFiles((int) $oldId);
}
PersonalAccessToken::whereIn('tokenable_id', $old)->delete();
User::whereIn('id', $old)->delete();

$a = User::factory()->create(['email' => 'p099-a@example.test']);
$b = User::factory()->create(['email' => 'p099-b@example.test']);

$relaxplan = fn (User $u) => $u->createToken('mobile-relaxplan-android', ['relaxplan'])->plainTextToken;

echo "\nSalin dua token ini ke Variables koleksi Postman (kolom Current value):\n";
echo 'tokenA = '.$relaxplan($a)."\n";
echo 'tokenB = '.$relaxplan($b)."\n";
