<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan tidur manual; tidak boleh masuk log, tampilan admin, atau masukan AI. `sleep_date` adalah tanggal
 * bangun; jam tanpa zona waktu; durasi dihitung klien.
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
