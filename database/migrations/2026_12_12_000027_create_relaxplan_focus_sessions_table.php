<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENT-P07 (Relaxplan) Fase 2: sesi fokus dan jeda Pomodoro yang sudah selesai atau dihentikan. Hanya angka
 * dan cap waktu UTC; tanpa judul atau isi (RULE-P040). `task_id` opsional dan `ON DELETE SET NULL`: sesi tetap
 * menjadi riwayat walau tugasnya dibuang (penjaga di `PruneSyncData` menaikkan `updated_at` agar perubahan itu
 * ikut pull). TASK-P070.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relaxplan_focus_sessions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('task_id')->nullable()->constrained('relaxplan_tasks')->nullOnDelete();
            $table->string('kind', 12);                                  // focus | short_break | long_break
            $table->unsignedInteger('planned_seconds');                  // 1..focus_max_seconds
            $table->unsignedInteger('actual_seconds');                   // 0..focus_max_seconds
            $table->timestamp('started_at', 6);                          // UTC
            $table->timestamp('ended_at', 6);                            // UTC; sesi hanya disinkron setelah berakhir
            $table->boolean('completed')->default(false);                // selesai penuh (true) atau dihentikan lebih awal
            $table->timestamps(6);
            $table->timestamp('deleted_at', 6)->nullable();

            $table->index(['user_id', 'updated_at', 'id']);
            $table->index(['user_id', 'started_at']);
            $table->index('task_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relaxplan_focus_sessions');
    }
};
