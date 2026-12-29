<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan persetujuan consent AI Relaxplan. Terpisah dari consent RelaxMate:
 * kolom `ai_consent_*` milik RelaxMate tidak disentuh. Hanya waktu dan versi teks; tanpa pilihan pelatihan
 * (Relaxplan tidak mengekspor data untuk pelatihan). Kolom ikut terhapus bersama baris pengguna.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('relaxplan_ai_consent_at')->nullable()->after('ai_training_consent_version');
            $table->unsignedSmallInteger('relaxplan_ai_consent_version')->nullable()->after('relaxplan_ai_consent_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['relaxplan_ai_consent_at', 'relaxplan_ai_consent_version']);
        });
    }
};
