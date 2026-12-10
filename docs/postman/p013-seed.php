<?php

// TASK-P013: data uji untuk API-P003 (POST /relaxplan/split). Dijalankan DI DALAM tinker:
//   php artisan tinker
//   include 'docs/postman/p013-seed.php';
// Hanya akun @example.test (RULE-008). Aman dijalankan ulang: akun p013-* lama dihapus dulu (data Relaxplan dan
// catatan permintaan ikut terhapus lewat cascade). Tidak memanggil Groq.
//
// Batas per menit `relaxplan-split` adalah 3 per pengguna, dan setiap permintaan (juga yang ditolak 422) dihitung.
// Karena itu koleksi memakai akun terpisah supaya tidak saling membatasi:
//   a1, a2, a3 : akun terverifikasi dengan consent AI lengkap, masing-masing dipakai paling banyak tiga permintaan
//   a4         : akun khusus uji batas per menit (empat permintaan beruntun)
//   q          : kuota harian sudah habis (10 catatan ai_text = true hari ini)
//   f          : 10 catatan hari ini TANPA teks AI (cadangan); harus tetap boleh meminta
//   b          : terverifikasi, TANPA consent AI (uji 403 consent_required)
//   c          : email belum terverifikasi (uji 403 unverified)
// a3 punya satu kategori ("Kuliah"); b punya satu kategori ("Milik B") untuk uji kategori milik orang lain.

use App\Actions\Consent\GrantAiConsent;
use App\Actions\Consent\RecordTrainingConsent;
use App\Enums\TrainingConsentChoice;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

$old = User::where('email', 'like', 'p013-%@example.test')->pluck('id');
PersonalAccessToken::whereIn('tokenable_id', $old)->delete();
User::whereIn('id', $old)->delete();

$consented = function (string $name): User {
    $user = User::factory()->create(['email' => "p013-{$name}@example.test"]);
    app(GrantAiConsent::class)->handle($user);
    app(RecordTrainingConsent::class)->handle($user, TrainingConsentChoice::Denied);

    return $user;
};

$a1 = $consented('a1');
$a2 = $consented('a2');
$a3 = $consented('a3');
$a4 = $consented('a4');
$q = $consented('q');
$f = $consented('f');
$b = User::factory()->create(['email' => 'p013-b@example.test']);
$c = User::factory()->unverified()->create(['email' => 'p013-c@example.test']);

$now = now()->utc()->format('Y-m-d H:i:s.u');
$category = function (User $user, string $name) use ($now): string {
    $id = (string) Str::uuid();
    DB::table('relaxplan_categories')->insert([
        'id' => $id, 'user_id' => $user->id, 'name' => $name, 'color_key' => 'lavender', 'icon_key' => 'book-open',
        'sort_order' => 0, 'is_default' => false, 'created_at' => $now, 'updated_at' => $now,
    ]);

    return $id;
};
$categoryA3 = $category($a3, 'Kuliah');
$categoryB = $category($b, 'Milik B');

$requests = function (User $user, int $count, bool $aiText) use ($now): void {
    for ($i = 0; $i < $count; $i++) {
        DB::table('relaxplan_split_requests')->insert([
            'user_id' => $user->id, 'created_at' => $now, 'success' => true, 'ai_text' => $aiText, 'days_count' => 3, 'duration_ms' => 100,
        ]);
    }
};
$requests($q, 10, true);
$requests($f, 10, false);

$relaxplan = fn (User $u) => $u->createToken('mobile-relaxplan-android', ['relaxplan'])->plainTextToken;
$relaxmate = fn (User $u) => $u->createToken('mobile-android', ['relaxmate'])->plainTextToken;

echo "\nSalin nilai ini ke Variables koleksi Postman (kolom Current value):\n";
echo 'tokenA1 = '.$relaxplan($a1)."\n";
echo 'tokenA2 = '.$relaxplan($a2)."\n";
echo 'tokenA3 = '.$relaxplan($a3)."\n";
echo 'tokenA4 = '.$relaxplan($a4)."\n";
echo 'tokenQ  = '.$relaxplan($q)." (kuota habis)\n";
echo 'tokenF  = '.$relaxplan($f)." (hanya catatan cadangan)\n";
echo 'tokenB  = '.$relaxplan($b)." (tanpa consent AI)\n";
echo 'tokenC  = '.$relaxplan($c)." (email belum terverifikasi)\n";
echo 'tokenRm = '.$relaxmate($a1)." (token RelaxMate milik a1)\n";
echo 'categoryA3 = '.$categoryA3." (kategori milik a3)\n";
echo 'categoryB  = '.$categoryB." (kategori milik b)\n";
echo "\nTunggu 1 menit sebelum menjalankan koleksi lagi (batas per menit).\n";
