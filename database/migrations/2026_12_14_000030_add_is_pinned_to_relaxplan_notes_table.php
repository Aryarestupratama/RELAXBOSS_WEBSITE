<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** ENT-P08: catatan yang disematkan (FR-P030, OQ-P66). TASK-P091. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relaxplan_notes', function (Blueprint $table): void {
            $table->boolean('is_pinned')->default(false)->after('understanding');
        });
    }

    public function down(): void
    {
        Schema::table('relaxplan_notes', function (Blueprint $table): void {
            $table->dropColumn('is_pinned');
        });
    }
};
