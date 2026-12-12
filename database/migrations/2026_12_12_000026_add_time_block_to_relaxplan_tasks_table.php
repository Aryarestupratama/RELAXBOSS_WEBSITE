<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENT-P03 (Relaxplan) Fase 2: blok jam pada timeline Jadwal (hari blok = `due_date`). Jam mengambang
 * (ADR-P05), sama seperti `due_time`. Kolom kosong berarti tugas tidak punya blok. Aturan isi (butuh
 * `due_date`, `end_time` setelah `start_time`) divalidasi aplikasi (`RelaxplanEntity`, `ApplySyncMutations`).
 * TASK-P070.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relaxplan_tasks', function (Blueprint $table): void {
            $table->time('start_time')->nullable()->after('due_time');
            $table->time('end_time')->nullable()->after('start_time');
        });
    }

    public function down(): void
    {
        Schema::table('relaxplan_tasks', function (Blueprint $table): void {
            $table->dropColumn(['start_time', 'end_time']);
        });
    }
};
