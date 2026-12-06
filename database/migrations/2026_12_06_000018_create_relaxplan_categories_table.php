<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENT-P01 (Relaxplan, Schema mobile): kategori tugas. Entitas sinkron: `id` UUID dibuat klien
 * (kategori bawaan dibuat server oleh `SeedDefaultCategories`), `updated_at` diisi server (UTC, 6 digit),
 * `deleted_at` adalah tombstone. TASK-P010.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relaxplan_categories', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('color_key', 16);                  // lavender | sky | mint | peach (kunci token, bukan heksadesimal)
            $table->string('icon_key', 32);                   // kunci dari set ikon tetap
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_default')->default(false);    // bawaan: tidak dapat dihapus atau diganti nama
            $table->timestamps(6);
            $table->timestamp('deleted_at', 6)->nullable();   // tombstone, dibersihkan setelah 90 hari

            $table->index(['user_id', 'updated_at', 'id']);   // kursor sinkron
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relaxplan_categories');
    }
};
