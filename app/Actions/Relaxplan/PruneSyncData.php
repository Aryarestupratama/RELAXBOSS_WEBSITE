<?php

declare(strict_types=1);

namespace App\Actions\Relaxplan;

use App\Support\Relaxplan\SyncTime;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Membuang tombstone dan catatan mutasi yang sudah melewati masa simpan. Idempoten.
 *
 * Urutan hapus: tautan dan lampiran, sesi fokus, lalu subtugas, tugas, rencana, dan kategori. Aksi FK (`CASCADE`,
 * `SET NULL`) tidak mengubah `updated_at` sehingga tidak terbawa pull, karena itu:
 * - subtugas aktif milik tugas yang kedaluwarsa ditandai hapus, dan tugasnya baru dibuang pada putaran berikutnya;
 * - rujukan dari baris aktif ke data yang akan dibuang dikosongkan dan `updated_at` dinaikkan.
 */
final class PruneSyncData
{
    /**
     * @return array{attachments: int, links: int, focus_sessions: int, sleep_logs: int, event_reminders: int, notes: int, subtasks: int, tasks: int, plans: int, categories: int, mutations: int} jumlah baris yang dibuang
     */
    public function handle(): array
    {
        $now = SyncTime::now();
        $tombstoneCutoff = SyncTime::toDb($now->subDays((int) config('relaxboss.relaxplan.sync.tombstone_days')));
        $mutationCutoff = SyncTime::toDb($now->subDays((int) config('relaxboss.relaxplan.sync.mutation_days')));
        $stamp = SyncTime::toDb($now);

        return DB::transaction(function () use ($tombstoneCutoff, $mutationCutoff, $stamp): array {
            $focusSessions = $this->expired('relaxplan_focus_sessions', $tombstoneCutoff)->delete();

            DB::table('relaxplan_focus_sessions')
                ->whereNull('deleted_at')
                ->whereIn('task_id', $this->expired('relaxplan_tasks', $tombstoneCutoff)->select('id'))
                ->update(['task_id' => null, 'updated_at' => $stamp]);

            // Tombstone tautan dan lampiran (berkasnya sudah dibuang saat dihapus); hanya barisnya.
            $links = $this->expired('relaxplan_links', $tombstoneCutoff)->delete();
            $attachments = $this->expired('relaxplan_attachments', $tombstoneCutoff)->delete();

            $sleepLogs = $this->expired('relaxplan_sleep_logs', $tombstoneCutoff)->delete();

            $eventReminders = $this->expired('relaxplan_event_reminders', $tombstoneCutoff)->delete();

            $notes = $this->expired('relaxplan_notes', $tombstoneCutoff)->delete();

            DB::table('relaxplan_notes')
                ->whereNull('deleted_at')
                ->whereIn('task_id', $this->expired('relaxplan_tasks', $tombstoneCutoff)->select('id'))
                ->update(['task_id' => null, 'updated_at' => $stamp]);

            $subtasks = $this->expired('relaxplan_subtasks', $tombstoneCutoff)->delete();

            DB::table('relaxplan_subtasks')
                ->whereNull('deleted_at')
                ->whereIn('task_id', $this->expired('relaxplan_tasks', $tombstoneCutoff)->select('id'))
                ->update(['deleted_at' => $stamp, 'updated_at' => $stamp]);

            $tasks = $this->expired('relaxplan_tasks', $tombstoneCutoff)
                ->whereNotExists(static function (Builder $query): void {
                    $query->selectRaw('1')
                        ->from('relaxplan_subtasks')
                        ->whereColumn('relaxplan_subtasks.task_id', 'relaxplan_tasks.id');
                })
                ->delete();

            DB::table('relaxplan_tasks')
                ->whereNull('deleted_at')
                ->whereIn('plan_id', $this->expired('relaxplan_plans', $tombstoneCutoff)->select('id'))
                ->update(['plan_id' => null, 'updated_at' => $stamp]);

            $plans = $this->expired('relaxplan_plans', $tombstoneCutoff)->delete();

            foreach (['relaxplan_tasks', 'relaxplan_plans', 'relaxplan_notes'] as $child) {
                DB::table($child)
                    ->whereNull('deleted_at')
                    ->whereIn('category_id', $this->expired('relaxplan_categories', $tombstoneCutoff)->select('id'))
                    ->update(['category_id' => null, 'updated_at' => $stamp]);
            }

            $categories = $this->expired('relaxplan_categories', $tombstoneCutoff)->delete();

            $mutations = DB::table('relaxplan_mutations')->where('applied_at', '<', $mutationCutoff)->delete();

            return [
                'attachments' => (int) $attachments,
                'links' => (int) $links,
                'focus_sessions' => (int) $focusSessions,
                'sleep_logs' => (int) $sleepLogs,
                'event_reminders' => (int) $eventReminders,
                'notes' => (int) $notes,
                'subtasks' => (int) $subtasks,
                'tasks' => (int) $tasks,
                'plans' => (int) $plans,
                'categories' => (int) $categories,
                'mutations' => (int) $mutations,
            ];
        });
    }

    /** Baris tombstone yang sudah lewat masa simpan. Selalu mulai dari kueri baru. */
    private function expired(string $table, string $cutoff): Builder
    {
        return DB::table($table)->whereNotNull('deleted_at')->where('deleted_at', '<', $cutoff);
    }
}
