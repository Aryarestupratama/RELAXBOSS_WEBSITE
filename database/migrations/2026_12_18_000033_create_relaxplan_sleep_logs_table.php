<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENT-P12 (Relaxplan) Fase 3: catatan tidur manual (FR-P035; OQ-P99a, OQ-P115a). Data tidur tidak boleh masuk log,
 * tampilan admin, atau masukan AI (RULE-040). `sleep_date` adalah tanggal bangun; `bedtime` dan `wake_time` jam
 * mengambang tanpa zona waktu. Durasi dihitung klien (bangun lebih awal atau sama dengan jam tidur berarti lewat
 * tengah malam). TASK-P121.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relaxplan_sleep_logs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('sleep_date');
            $table->time('bedtime');
            $table->time('wake_time');
            $table->timestamps(6);
            $table->timestamp('deleted_at', 6)->nullable();

            $table->index(['user_id', 'updated_at', 'id']);
            $table->index(['user_id', 'sleep_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relaxplan_sleep_logs');
    }
};
