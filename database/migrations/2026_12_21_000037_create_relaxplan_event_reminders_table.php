<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENT-P13 (Relaxplan): pengingat acara (FR-P055; ADR-P19 mobile). Terpisah dari tugas: tanpa status selesai dan
 * tidak ikut progres, statistik, Eisenhower, Kanban, atau Bagi dengan AI. Judul dan catatan adalah isi pengguna dan
 * tidak boleh masuk log, tampilan admin, atau masukan AI (RULE-040). `starts_on` dan `starts_at` adalah tanggal dan
 * jam mengambang tanpa zona waktu; `starts_at` kosong berarti acara seharian. `reminder_offsets` berisi menit
 * sebelum acara dipisah koma (format sama dengan tugas). `repeat_rule` berisi aturan pengulangan sebagai teks JSON;
 * bentuk isinya diputuskan di TASK-P161. TASK-P158.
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
