<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENT-P03 (Relaxplan): aturan pengulangan tugas (FR-P056). `repeat_rule` berisi teks JSON (objek); kosong (null)
 * berarti tugas tidak berulang, dan tugas lama tidak diisi. Server hanya menyimpan dan memeriksa bahwa isinya JSON
 * objek yang sah; bentuk isinya diputuskan di TASK-P161. TASK-P158.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relaxplan_tasks', function (Blueprint $table): void {
            $table->string('repeat_rule', 255)->nullable()->after('reminder_offsets');
        });
    }

    public function down(): void
    {
        Schema::table('relaxplan_tasks', function (Blueprint $table): void {
            $table->dropColumn('repeat_rule');
        });
    }
};
