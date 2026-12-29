<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Bawaan `default_view` menjadi `schedule`; hanya berlaku untuk baris baru. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relaxplan_settings', function (Blueprint $table): void {
            $table->string('default_view', 12)->default('schedule')->change();
        });
    }

    public function down(): void
    {
        Schema::table('relaxplan_settings', function (Blueprint $table): void {
            $table->string('default_view', 12)->default('list')->change();
        });
    }
};
