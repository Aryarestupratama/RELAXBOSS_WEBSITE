<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENT-P03 (Relaxplan, Fase 4, FR-P040a): penilaian Eisenhower per tugas. `is_important` dan `is_urgent` berisi
 * jawaban pengguna atas dua pertanyaan Penting dan Mendesak. Kosong (null) berarti tugas belum dinilai; tanpa
 * nilai bawaan dan tanpa isi ulang untuk tugas lama (OQ-P130b). Kolom `priority` tetap wajib; nilainya diturunkan
 * klien dari kuadran saat penilaian disimpan (OQ-P130a), bukan oleh server.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relaxplan_tasks', function (Blueprint $table): void {
            $table->boolean('is_important')->nullable()->after('reminder_offsets');
            $table->boolean('is_urgent')->nullable()->after('is_important');
        });
    }

    public function down(): void
    {
        Schema::table('relaxplan_tasks', function (Blueprint $table): void {
            $table->dropColumn(['is_important', 'is_urgent']);
        });
    }
};
