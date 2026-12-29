<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengingat acara, terpisah dari tugas. Judul dan catatan tidak boleh masuk log, tampilan admin, atau masukan AI.
 * Tanggal dan jam tanpa zona waktu; `starts_at` kosong berarti seharian. `repeat_rule` berupa teks JSON.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relaxplan_event_reminders', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 255);                                // batas isi 120 karakter divalidasi aplikasi
            $table->text('note')->nullable();                            // batas isi 2000 karakter divalidasi aplikasi
            $table->date('starts_on');
            $table->time('starts_at')->nullable();
            $table->string('reminder_offsets', 40)->nullable();
            $table->string('repeat_rule', 255)->nullable();
            $table->timestamps(6);
            $table->timestamp('deleted_at', 6)->nullable();

            $table->index(['user_id', 'updated_at', 'id']);
            $table->index(['user_id', 'starts_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relaxplan_event_reminders');
    }
};
