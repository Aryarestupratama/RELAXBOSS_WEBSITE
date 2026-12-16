<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENT-P09 (lampiran berkas) dan ENT-P11 (tautan lampiran), Relaxplan Fase 3. TASK-P099.
 *
 * `owner_id` menunjuk tugas atau catatan (`owner_type`) milik pengguna yang sama; tanpa FK karena polimorfik,
 * keterkaitannya dijaga Action. Berkas ada di disk privat (`storage_path`), tidak pernah tautan publik (RULE-P042).
 * Nama berkas dan tautan adalah isi pengguna: tidak boleh masuk log atau tampilan admin (RULE-040).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relaxplan_attachments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('owner_type', 8);                   // task | note
            $table->uuid('owner_id');
            $table->string('original_name', 200);
            $table->string('mime', 100);
            $table->unsignedInteger('size_bytes');
            $table->string('storage_path');
            $table->timestamps(6);
            $table->timestamp('deleted_at', 6)->nullable();

            $table->index(['user_id', 'updated_at', 'id']);
            $table->index(['user_id', 'owner_type', 'owner_id']);
        });

        Schema::create('relaxplan_links', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('owner_type', 8);                   // task | note
            $table->uuid('owner_id');
            $table->string('url', 2000);
            $table->string('description', 200);
            $table->timestamps(6);
            $table->timestamp('deleted_at', 6)->nullable();

            $table->index(['user_id', 'updated_at', 'id']);
            $table->index(['user_id', 'owner_type', 'owner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relaxplan_links');
        Schema::dropIfExists('relaxplan_attachments');
    }
};
