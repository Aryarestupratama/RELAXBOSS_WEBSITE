<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENT-P08 (Relaxplan) Fase 3: catatan belajar (FR-P030). Isinya tidak boleh masuk log atau tampilan admin
 * (RULE-040). Tanggal mengambang. TASK-P090.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relaxplan_notes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('task_id')->nullable()->constrained('relaxplan_tasks')->nullOnDelete();
            $table->foreignUuid('category_id')->nullable()->constrained('relaxplan_categories')->nullOnDelete();
            $table->date('note_date');
            $table->string('topic');
            $table->longText('body')->nullable();
            $table->unsignedTinyInteger('understanding')->nullable();    // 1..3, refleksi diri saja
            $table->timestamps(6);
            $table->timestamp('deleted_at', 6)->nullable();

            $table->index(['user_id', 'updated_at', 'id']);
            $table->index(['user_id', 'note_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relaxplan_notes');
    }
};
