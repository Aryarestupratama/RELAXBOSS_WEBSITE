<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENT-P05 (Relaxplan, TASK-P136): tema warna pilihan pengguna (FR-P036). Satu dari `lavender` (bawaan), `ungu`,
 * `mawar`, `mint`, `langit`, `persik`. Baris pengaturan yang sudah ada mendapat `lavender` tanpa mengubah
 * `updated_at`; klien memakai bawaan yang sama. Nilai yang sah divalidasi aplikasi (`RelaxplanEntity`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relaxplan_settings', function (Blueprint $table): void {
            $table->string('theme', 12)->default('lavender')->after('pomodoro_cycles');
        });
    }

    public function down(): void
    {
        Schema::table('relaxplan_settings', function (Blueprint $table): void {
            $table->dropColumn('theme');
        });
    }
};
