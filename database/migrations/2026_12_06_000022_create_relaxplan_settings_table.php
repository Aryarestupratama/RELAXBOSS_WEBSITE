<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENT-P05 (Relaxplan): pengaturan, satu baris per pengguna (PK = `user_id`; entitas sinkron `settings`
 * memakai `id = user_id`, lihat OQ-P12). Kolom Pomodoro (Fase 2) ditambahkan pada task fasenya.
 * Tanpa `deleted_at`. TASK-P010.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relaxplan_settings', function (Blueprint $table): void {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->time('bedtime')->default('21:00:00');                        // mengambang
            $table->unsignedSmallInteger('sleep_target_minutes')->default(480);  // 240..720
            $table->boolean('sleep_reminder_enabled')->default(true);
            $table->boolean('midsleep_affirmation_enabled')->default(true);
            $table->boolean('sleep_conflict_hint_enabled')->default(true);
            $table->string('reminder_offsets', 40)->default('1440,60,0');        // menit sebelum tenggat, dipisah koma
            $table->boolean('hide_title_on_lockscreen')->default(false);
            $table->unsignedTinyInteger('day_start_hour')->default(4);           // 0..6
            $table->string('default_view', 12)->default('list');                 // list | schedule | matrix | kanban
            $table->string('priority_method', 8)->default('level');              // level | matrix
            $table->timestamps(6);

            $table->index('updated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relaxplan_settings');
    }
};
