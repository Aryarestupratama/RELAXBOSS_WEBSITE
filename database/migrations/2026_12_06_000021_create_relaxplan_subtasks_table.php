<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENT-P04 (Relaxplan): subtugas. `user_id` disimpan juga di sini agar sinkron per pengguna tanpa gabungan
 * tabel; kesamaan pemilik dengan tugas induk diperiksa aplikasi (TASK-P012). `title` polos (OQ-S1). TASK-P010.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relaxplan_subtasks', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('task_id')->constrained('relaxplan_tasks')->cascadeOnDelete();
            $table->string('title', 255);                     // batas isi 120 karakter divalidasi aplikasi
            $table->boolean('done')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0); // maks. 20 subtugas per tugas (validasi aplikasi)
            $table->timestamps(6);
            $table->timestamp('deleted_at', 6)->nullable();

            $table->index(['user_id', 'updated_at', 'id']);
            $table->index('task_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relaxplan_subtasks');
    }
};
