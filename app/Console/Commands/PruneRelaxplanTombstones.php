<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Relaxplan\PruneSyncData;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * `php artisan relaxplan:prune-tombstones` (TASK-P016). Dijadwalkan harian di `routes/console.php` dan boleh
 * dijalankan manual; aman diulang. Log dan keluaran hanya memuat jumlah baris (RULE-P040).
 */
final class PruneRelaxplanTombstones extends Command
{
    protected $signature = 'relaxplan:prune-tombstones';

    protected $description = 'Buang tombstone Relaxplan yang lebih tua dari 90 hari dan catatan mutasi yang lebih tua dari 30 hari (angka dari config).';

    public function handle(PruneSyncData $prune): int
    {
        $deleted = $prune->handle();

        Log::info('relaxplan.pruned', $deleted);

        $this->table(
            ['Tabel', 'Baris dibuang'],
            array_map(
                static fn (string $table, int $rows): array => [$table, $rows],
                array_keys($deleted),
                $deleted,
            ),
        );
        $this->info('Selesai. Baris dibuang: '.array_sum($deleted).'.');

        return self::SUCCESS;
    }
}
