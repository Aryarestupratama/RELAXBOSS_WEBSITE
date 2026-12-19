<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENT-P05 (Relaxplan, TASK-P135): nilai bawaan `default_view` berubah dari `list` ke `schedule`. Pengaturan
 * "Tampilan Jadwal" di mobile hanya menawarkan Jadwal, Eisenhower, dan Kanban (tanpa Daftar), dan Jadwal tetap
 * dibuka di Minggu. Hanya nilai bawaan baris baru yang berubah; baris yang sudah ada tidak diubah (aplikasi belum
 * dirilis; mobile memperlakukan `list` lama sebagai `schedule`). Nilai yang diterima validasi tidak berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relaxplan_settings', function (Blueprint $table): void {
            $table->string('default_view', 12)->default('schedule')->change();
        });
    }

    public function down(): void
    {
        Schema::table('relaxplan_settings', function (Blueprint $table): void {
            $table->string('default_view', 12)->default('list')->change();
        });
    }
};
