<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENT-P03 (Relaxplan): pengingat tenggat per tugas. `reminder_offsets` berisi menit sebelum tenggat, dipisah
 * koma (mis. `30` atau `1440,60,0`), format yang sama dengan `relaxplan_settings.reminder_offsets`. Kosong
 * (null) berarti tugas mengikuti pengaturan pengguna. Mengakhiri OQ-S2 (per tugas, bukan hanya global).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relaxplan_tasks', function (Blueprint $table): void {
            $table->string('reminder_offsets', 40)->nullable()->after('estimate_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('relaxplan_tasks', function (Blueprint $table): void {
            $table->dropColumn('reminder_offsets');
        });
    }
};
