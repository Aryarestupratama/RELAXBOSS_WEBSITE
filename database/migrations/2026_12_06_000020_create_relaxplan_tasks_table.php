<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENT-P03 (Relaxplan): tugas. Kolom Fase 2 (`start_time`, `end_time`) dan Fase 4 (`is_important`,
 * `is_urgent`) ditambahkan pada task fasenya (Schema mobile A-S3). `title` dan `description` disimpan polos
 * (keputusan OQ-S1). Tanggal dan jam tenggat mengambang (ADR-P05); `completed_at` UTC. TASK-P010.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relaxplan_tasks', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('category_id')->nullable()->constrained('relaxplan_categories')->nullOnDelete();
            $table->foreignUuid('plan_id')->nullable()->constrained('relaxplan_plans')->nullOnDelete();
            $table->unsignedSmallInteger('plan_part')->nullable();        // urutan bagian 1..N
            $table->unsignedTinyInteger('portion_percent')->nullable();   // 1..100
            $table->string('source', 8)->default('manual');               // manual | ai
            $table->string('title', 255);                                 // batas isi 120 karakter divalidasi aplikasi
            $table->text('description')->nullable();                      // batas isi 2.000 karakter divalidasi aplikasi
            $table->unsignedTinyInteger('priority')->default(2);          // 1 Tinggi, 2 Sedang, 3 Rendah
            $table->unsignedTinyInteger('status')->default(0);            // 0 Belum, 1 Dikerjakan, 2 Selesai
            $table->date('due_date')->nullable();
            $table->time('due_time')->nullable();                         // hanya bila due_date terisi (divalidasi aplikasi)
            $table->unsignedSmallInteger('estimate_minutes')->nullable(); // 1..1440
            $table->timestamp('completed_at', 6)->nullable();             // UTC; terisi saat status 2
            $table->timestamps(6);
            $table->timestamp('deleted_at', 6)->nullable();

            $table->index(['user_id', 'updated_at', 'id']);
            $table->index(['user_id', 'due_date']);
            $table->index(['user_id', 'plan_id']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relaxplan_tasks');
    }
};
