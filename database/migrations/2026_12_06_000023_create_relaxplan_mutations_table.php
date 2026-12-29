<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Catatan idempotensi mutasi sinkron: hanya ID dan jenis entitas. Dibersihkan setelah 30 hari. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relaxplan_mutations', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('mutation_id');
            $table->string('entity', 24);
            $table->timestamp('applied_at', 6);

            $table->primary(['user_id', 'mutation_id']);
            $table->index('applied_at');                      // pembersihan 30 hari
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relaxplan_mutations');
    }
};
