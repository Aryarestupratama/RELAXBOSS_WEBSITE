<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tema warna: `lavender` (bawaan), `ungu`, `mawar`, `mint`, `langit`, atau `persik`. Tidak mengubah `updated_at`
 * baris lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relaxplan_settings', function (Blueprint $table): void {
            $table->string('theme', 12)->default('lavender')->after('pomodoro_cycles');
        });
    }

    public function down(): void
    {
        Schema::table('relaxplan_settings', function (Blueprint $table): void {
            $table->dropColumn('theme');
        });
    }
};
