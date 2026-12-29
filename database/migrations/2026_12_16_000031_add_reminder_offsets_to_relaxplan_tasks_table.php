<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengingat tenggat per tugas: menit sebelum tenggat dipisah koma (mis. `1440,60,0`). Null berarti mengikuti
 * pengaturan pengguna.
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
