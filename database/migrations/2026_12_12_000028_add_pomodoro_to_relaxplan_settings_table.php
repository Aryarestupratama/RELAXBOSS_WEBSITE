<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENT-P05 (Relaxplan) Fase 2: pengaturan Pomodoro. Bawaan 25, 5, 15 menit dan 4 sesi per siklus (FR-P023).
 * Baris pengaturan yang sudah ada mendapat nilai bawaan tanpa mengubah `updated_at`; klien memakai bawaan
 * yang sama, jadi tidak ada perbedaan yang perlu ditarik. Rentang nilai divalidasi aplikasi. TASK-P070.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relaxplan_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('pomodoro_focus_minutes')->default(25)->after('priority_method');          // 5..90
            $table->unsignedTinyInteger('pomodoro_short_break_minutes')->default(5)->after('pomodoro_focus_minutes'); // 1..30
            $table->unsignedTinyInteger('pomodoro_long_break_minutes')->default(15)->after('pomodoro_short_break_minutes'); // 5..60
            $table->unsignedTinyInteger('pomodoro_cycles')->default(4)->after('pomodoro_long_break_minutes');      // 2..8
        });
    }

    public function down(): void
    {
        Schema::table('relaxplan_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'pomodoro_focus_minutes',
                'pomodoro_short_break_minutes',
                'pomodoro_long_break_minutes',
                'pomodoro_cycles',
            ]);
        });
    }
};
