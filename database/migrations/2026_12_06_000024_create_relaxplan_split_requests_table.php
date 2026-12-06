<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENT-P10 (Relaxplan): catatan permintaan Bagi dengan AI, hanya untuk kuota harian per pengguna dan
 * pemantauan teknis. TIDAK menyimpan judul, catatan, atau keluaran AI (ADR-P10, RULE-P083). TASK-P010.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relaxplan_split_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at', 6);               // kuota harian dihitung dari sini
            $table->boolean('success');
            $table->boolean('ai_text');
            $table->unsignedSmallInteger('days_count');
            $table->unsignedInteger('duration_ms');

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relaxplan_split_requests');
    }
};
