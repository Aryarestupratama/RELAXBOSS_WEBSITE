<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Aturan pengulangan tugas sebagai objek JSON; null berarti tidak berulang. Server hanya memeriksa keabsahan JSON. */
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
