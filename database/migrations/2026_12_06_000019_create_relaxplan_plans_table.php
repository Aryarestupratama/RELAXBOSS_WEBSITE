<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENT-P02 (Relaxplan): satu baris per pembagian AI yang diterapkan. Teks pribadi (`title`) disimpan polos
 * (keputusan OQ-S1: tanpa cast `encrypted`). TASK-P010.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relaxplan_plans', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 255);                     // batas isi 120 karakter divalidasi aplikasi (config)
            $table->foreignUuid('category_id')->nullable()->constrained('relaxplan_categories')->nullOnDelete();
            $table->date('start_date');                       // tanggal mengambang (ADR-P05), tanpa zona waktu
            $table->date('end_date');
            $table->unsignedSmallInteger('minutes_per_day');  // 15..720 (validasi aplikasi)
            $table->string('skip_weekdays', 20)->nullable();  // hari ISO 1..7 dipisah koma
            $table->string('method_key', 32);                 // nilai final menunggu OQ-P1
            $table->boolean('ai_text')->default(false);       // teks bagian dari AI atau fallback
            $table->timestamps(6);
            $table->timestamp('deleted_at', 6)->nullable();

            $table->index(['user_id', 'updated_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relaxplan_plans');
    }
};
