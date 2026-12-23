<?php

declare(strict_types=1);

namespace App\Enums;

use Carbon\CarbonImmutable;

/**
 * Entitas Relaxplan yang disinkron (API-P001, API-P002; Schema Relaxplan ENT-P01 s.d. ENT-P05 dan ENT-P07).
 *
 * Satu tempat untuk: tabel, kolom yang boleh ditulis klien, tipe kolom (untuk normalisasi dan keluaran pull),
 * kolom yang menunjuk induk, dan aturan validasi `data` mutasi. Fase 2 (TASK-P070) menambah entitas
 * `focus_session`, kolom `start_time` dan `end_time` pada tugas, dan kolom Pomodoro pada pengaturan; kolom
 * Fase 3 dan 4 sengaja belum ada. Nama kolom sama dengan kunci JSON.
 *
 * Fase 4 (TASK-P130) menambah `is_important` dan `is_urgent` (boolean nullable, penilaian Eisenhower, FR-P040a)
 * pada tugas; kosong berarti belum dinilai. `settings.priority_method` sudah ada sejak Fase 1.
 *
 * TASK-P158 menambah entitas `event_reminder` (pengingat acara, ENT-P13; FR-P055) dan kolom `repeat_rule` pada tugas
 * (FR-P056). `repeat_rule` disimpan sebagai teks JSON objek; bentuk isinya diputuskan di TASK-P161.
 */
enum RelaxplanEntity: string
{
    case Category = 'category';
    case Plan = 'plan';
    case Task = 'task';
    case Subtask = 'subtask';
    case Settings = 'settings';
    case FocusSession = 'focus_session';
    case Note = 'note';
    case Link = 'link';
    case Attachment = 'attachment';
    case SleepLog = 'sleep_log';
    case EventReminder = 'event_reminder';

    /** ID tetap baris `settings` (satu baris per pengguna; OQ-P12 pilihan B). */
    public const SETTINGS_ID = 'me';

    public function table(): string
    {
        return match ($this) {
            self::Category => 'relaxplan_categories',
            self::Plan => 'relaxplan_plans',
            self::Task => 'relaxplan_tasks',
            self::Subtask => 'relaxplan_subtasks',
            self::Settings => 'relaxplan_settings',
            self::FocusSession => 'relaxplan_focus_sessions',
            self::Note => 'relaxplan_notes',
            self::Link => 'relaxplan_links',
            self::Attachment => 'relaxplan_attachments',
            self::SleepLog => 'relaxplan_sleep_logs',
            self::EventReminder => 'relaxplan_event_reminders',
        };
    }

    /**
     * `attachment` hanya dibaca lewat pull: berkasnya masuk dan keluar lewat API-P004 sampai API-P006, jadi
     * mutasi `attachment` di API-P002 ditolak.
     */
    public function isReadOnly(): bool
    {
        return $this === self::Attachment;
    }

    /** `settings` tidak punya `id` dan tidak punya tombstone (kuncinya `user_id`). */
    public function isSettings(): bool
    {
        return $this === self::Settings;
    }

    /**
     * Kolom yang ditulis klien dan dikirim kembali lewat pull, beserta tipenya:
     * `string`, `int`, `bool`, `date`, `time`, `timestamp`.
     *
     * @return array<string, string>
     */
    public function columns(): array
    {
        return match ($this) {
            self::Category => [
                'name' => 'string',
                'color_key' => 'string',
                'icon_key' => 'string',
                'sort_order' => 'int',
                'is_default' => 'bool',
            ],
            self::Plan => [
                'title' => 'string',
                'category_id' => 'string',
                'start_date' => 'date',
                'end_date' => 'date',
                'minutes_per_day' => 'int',
                'skip_weekdays' => 'string',
                'method_key' => 'string',
                'ai_text' => 'bool',
            ],
            self::Task => [
                'category_id' => 'string',
                'plan_id' => 'string',
                'plan_part' => 'int',
                'portion_percent' => 'int',
                'source' => 'string',
                'title' => 'string',
                'description' => 'string',
                'priority' => 'int',
                'status' => 'int',
                'due_date' => 'date',
                'due_time' => 'time',
                'start_time' => 'time',
                'end_time' => 'time',
                'estimate_minutes' => 'int',
                'reminder_offsets' => 'string',
                'repeat_rule' => 'string',
                'is_important' => 'bool',
                'is_urgent' => 'bool',
                'completed_at' => 'timestamp',
            ],
            self::Subtask => [
                'task_id' => 'string',
                'title' => 'string',
                'done' => 'bool',
                'sort_order' => 'int',
            ],
            self::Settings => [
                'bedtime' => 'time',
                'sleep_target_minutes' => 'int',
                'sleep_reminder_enabled' => 'bool',
                'midsleep_affirmation_enabled' => 'bool',
                'sleep_conflict_hint_enabled' => 'bool',
                'reminder_offsets' => 'string',
                'hide_title_on_lockscreen' => 'bool',
                'day_start_hour' => 'int',
                'default_view' => 'string',
                'priority_method' => 'string',
                'pomodoro_focus_minutes' => 'int',
                'pomodoro_short_break_minutes' => 'int',
                'pomodoro_long_break_minutes' => 'int',
                'pomodoro_cycles' => 'int',
                'theme' => 'string',
            ],
            self::FocusSession => [
                'task_id' => 'string',
                'kind' => 'string',
                'planned_seconds' => 'int',
                'actual_seconds' => 'int',
                'started_at' => 'timestamp',
                'ended_at' => 'timestamp',
                'completed' => 'bool',
            ],
            self::Note => [
                'task_id' => 'string',
                'category_id' => 'string',
                'note_date' => 'date',
                'topic' => 'string',
                'body' => 'string',
                'understanding' => 'int',
                'is_pinned' => 'bool',
            ],
            self::Link => [
                'owner_type' => 'string',
                'owner_id' => 'string',
                'url' => 'string',
                'description' => 'string',
            ],
            // Metadata saja; `storage_path` tidak pernah dikirim ke klien.
            self::Attachment => [
                'owner_type' => 'string',
                'owner_id' => 'string',
                'original_name' => 'string',
                'mime' => 'string',
                'size_bytes' => 'int',
            ],
            // Catatan tidur manual (TASK-P121): tanggal bangun dan dua jam mengambang.
            self::SleepLog => [
                'sleep_date' => 'date',
                'bedtime' => 'time',
                'wake_time' => 'time',
            ],
            // Pengingat acara (TASK-P158): tanggal dan jam mengambang; `starts_at` kosong = seharian.
            self::EventReminder => [
                'title' => 'string',
                'note' => 'string',
                'starts_on' => 'date',
                'starts_at' => 'time',
                'reminder_offsets' => 'string',
                'repeat_rule' => 'string',
            ],
        };
    }

    /**
     * Kolom yang menunjuk entitas induk milik pengguna yang sama.
     *
     * @return array<string, self>
     */
    public function references(): array
    {
        return match ($this) {
            self::Plan => ['category_id' => self::Category],
            self::Task => ['category_id' => self::Category, 'plan_id' => self::Plan],
            self::Subtask => ['task_id' => self::Task],
            self::FocusSession => ['task_id' => self::Task],
            self::Note => ['task_id' => self::Task, 'category_id' => self::Category],
            default => [],
        };
    }

    /**
     * Aturan validasi `data` untuk op `upsert`. Kunci yang tidak tercantum di sini diabaikan (tidak pernah
     * ditulis). `client_updated_at` hanya informasi (ADR-P03) dan tidak disimpan.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, list<mixed>>
     */
    public function rules(array $data): array
    {
        $titleMax = (int) config('relaxboss.relaxplan.title_max_chars');
        $descriptionMax = (int) config('relaxboss.relaxplan.description_max_chars');
        $splitMaxDays = (int) config('relaxboss.relaxplan.split_max_days');
        $focusMaxSeconds = (int) config('relaxboss.relaxplan.focus_max_seconds');
        $topicMax = (int) config('relaxboss.relaxplan.note_topic_max_chars');
        $noteMax = (int) config('relaxboss.relaxplan.note_max_chars');
        $urlMax = (int) config('relaxboss.relaxplan.link_url_max_chars');
        $linkDescriptionMax = (int) config('relaxboss.relaxplan.link_description_max_chars');
        $info = ['client_updated_at' => ['sometimes', 'nullable', 'date']];
        $repeatRule = ['sometimes', 'nullable', 'string', 'max:255', 'json', self::repeatRuleIsObject(...)];

        return $info + match ($this) {
            self::Category => [
                'name' => ['required', 'string', 'max:60'],
                'color_key' => ['required', 'string', 'in:lavender,sky,mint,peach'],
                'icon_key' => ['required', 'string', 'max:32', 'regex:/^[a-z0-9-]+$/'],
                'sort_order' => ['sometimes', 'integer', 'between:0,65535'],
                // Diterima agar klien lama tidak ditolak, tetapi tidak pernah dipakai: hanya server yang membuat bawaan.
                'is_default' => ['sometimes', 'boolean'],
            ],
            self::Plan => [
                'title' => ['required', 'string', "max:{$titleMax}"],
                'category_id' => ['sometimes', 'nullable', 'uuid'],
                'start_date' => ['required', 'date_format:Y-m-d'],
                'end_date' => [
                    'required',
                    'date_format:Y-m-d',
                    'after_or_equal:start_date',
                    function (string $attribute, mixed $value, \Closure $fail) use ($data, $splitMaxDays): void {
                        $start = $data['start_date'] ?? null;

                        if (! is_string($start) || ! is_string($value)) {
                            return;
                        }

                        $days = (int) CarbonImmutable::parse($start)->diffInDays(CarbonImmutable::parse($value)) + 1;

                        if ($days > $splitMaxDays) {
                            $fail("Rentang rencana maksimal {$splitMaxDays} hari.");
                        }
                    },
                ],
                'minutes_per_day' => ['required', 'integer', 'between:15,720'],
                'skip_weekdays' => ['sometimes', 'nullable', 'string', 'max:20', 'regex:/^[1-7](,[1-7]){0,6}$/'],
                'method_key' => ['required', 'string', 'max:32', 'regex:/^[a-z0-9_]+$/'],
                'ai_text' => ['sometimes', 'boolean'],
            ],
            self::Task => [
                'category_id' => ['sometimes', 'nullable', 'uuid'],
                'plan_id' => ['sometimes', 'nullable', 'uuid'],
                'plan_part' => ['sometimes', 'nullable', 'integer', 'between:1,255'],
                'portion_percent' => ['sometimes', 'nullable', 'integer', 'between:1,100'],
                'source' => ['sometimes', 'string', 'in:manual,ai'],
                'title' => ['required', 'string', "max:{$titleMax}"],
                'description' => ['sometimes', 'nullable', 'string', "max:{$descriptionMax}"],
                'priority' => ['sometimes', 'integer', 'between:1,3'],
                'status' => ['sometimes', 'integer', 'between:0,2'],
                'due_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
                'due_time' => ['sometimes', 'nullable', 'date_format:H:i,H:i:s'],
                // Blok jam Jadwal (Fase 2). Keterkaitan antar-kolom (butuh `due_date`, `end_time` setelah
                // `start_time`) diperiksa di `ApplySyncMutations::applyTaskRules()` karena memperhitungkan nilai lama.
                'start_time' => ['sometimes', 'nullable', 'date_format:H:i,H:i:s'],
                'end_time' => ['sometimes', 'nullable', 'date_format:H:i,H:i:s'],
                'estimate_minutes' => ['sometimes', 'nullable', 'integer', 'between:1,1440'],
                // Pengingat per tugas: format sama dengan `settings.reminder_offsets`; null mengikuti pengaturan pengguna.
                'reminder_offsets' => ['sometimes', 'nullable', 'string', 'max:40', 'regex:/^\d{1,4}(,\d{1,4}){0,9}$/'],
                // Aturan pengulangan (FR-P056): teks JSON objek; bentuk isinya diputuskan di TASK-P161.
                'repeat_rule' => $repeatRule,
                // Penilaian Eisenhower (Fase 4): kosong = belum dinilai. Prioritas level diturunkan klien (OQ-P130a).
                'is_important' => ['sometimes', 'nullable', 'boolean'],
                'is_urgent' => ['sometimes', 'nullable', 'boolean'],
                'completed_at' => ['sometimes', 'nullable', 'date'],
            ],
            self::Subtask => [
                'task_id' => ['required', 'uuid'],
                'title' => ['required', 'string', "max:{$titleMax}"],
                'done' => ['sometimes', 'boolean'],
                'sort_order' => ['sometimes', 'integer', 'between:0,65535'],
            ],
            self::Settings => [
                'bedtime' => ['sometimes', 'date_format:H:i,H:i:s'],
                'sleep_target_minutes' => ['sometimes', 'integer', 'between:240,720'],
                'sleep_reminder_enabled' => ['sometimes', 'boolean'],
                'midsleep_affirmation_enabled' => ['sometimes', 'boolean'],
                'sleep_conflict_hint_enabled' => ['sometimes', 'boolean'],
                // Kosong berarti tanpa pengingat; disimpan sebagai teks kosong.
                'reminder_offsets' => ['sometimes', 'nullable', 'string', 'max:40', 'regex:/^\d{1,4}(,\d{1,4}){0,9}$/'],
                'hide_title_on_lockscreen' => ['sometimes', 'boolean'],
                'day_start_hour' => ['sometimes', 'integer', 'between:0,6'],
                'default_view' => ['sometimes', 'string', 'in:list,schedule,matrix,kanban'],
                'priority_method' => ['sometimes', 'string', 'in:level,matrix'],
                'pomodoro_focus_minutes' => ['sometimes', 'integer', 'between:5,90'],
                'pomodoro_short_break_minutes' => ['sometimes', 'integer', 'between:1,30'],
                'pomodoro_long_break_minutes' => ['sometimes', 'integer', 'between:5,60'],
                'pomodoro_cycles' => ['sometimes', 'integer', 'between:2,8'],
                'theme' => ['sometimes', 'required', 'string', 'in:lavender,ungu,mawar,mint,langit,persik'],
            ],
            self::FocusSession => [
                'task_id' => ['sometimes', 'nullable', 'uuid'],
                'kind' => ['required', 'string', 'in:focus,short_break,long_break'],
                'planned_seconds' => ['required', 'integer', "between:1,{$focusMaxSeconds}"],
                'actual_seconds' => ['required', 'integer', "between:0,{$focusMaxSeconds}"],
                'started_at' => ['required', 'date'],
                'ended_at' => ['required', 'date', 'after_or_equal:started_at'],
                'completed' => ['sometimes', 'boolean'],
            ],
            self::Note => [
                'task_id' => ['sometimes', 'nullable', 'uuid'],
                'category_id' => ['sometimes', 'nullable', 'uuid'],
                'note_date' => ['required', 'date_format:Y-m-d'],
                'topic' => ['required', 'string', "max:{$topicMax}"],
                'body' => ['sometimes', 'nullable', 'string', "max:{$noteMax}"],
                'understanding' => ['sometimes', 'nullable', 'integer', 'between:1,3'],
                'is_pinned' => ['sometimes', 'boolean'],
            ],
            // Pemilik (tugas atau catatan) diperiksa di `ApplySyncMutations::assertLinkOwner()`.
            self::Link => [
                'owner_type' => ['required', 'string', 'in:task,note'],
                'owner_id' => ['required', 'uuid'],
                'url' => ['required', 'string', "max:{$urlMax}", 'url:http,https'],
                'description' => ['required', 'string', "max:{$linkDescriptionMax}"],
            ],
            self::Attachment => [],
            self::SleepLog => [
                'sleep_date' => ['required', 'date_format:Y-m-d'],
                'bedtime' => ['required', 'date_format:H:i,H:i:s'],
                'wake_time' => ['required', 'date_format:H:i,H:i:s', 'different:bedtime'],
            ],
            self::EventReminder => [
                'title' => ['required', 'string', "max:{$titleMax}"],
                'note' => ['sometimes', 'nullable', 'string', "max:{$descriptionMax}"],
                'starts_on' => ['required', 'date_format:Y-m-d'],
                // Kosong berarti acara seharian.
                'starts_at' => ['sometimes', 'nullable', 'date_format:H:i,H:i:s'],
                // Menit sebelum acara, format sama dengan tugas; null = bawaan acara di klien.
                'reminder_offsets' => ['sometimes', 'nullable', 'string', 'max:40', 'regex:/^\d{1,4}(,\d{1,4}){0,9}$/'],
                'repeat_rule' => $repeatRule,
            ],
        };
    }

    /** Aturan `repeat_rule`: JSON yang sah harus berupa objek (bukan angka, teks, `null`, atau daftar). */
    private static function repeatRuleIsObject(string $attribute, mixed $value, \Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        if (! json_decode($value) instanceof \stdClass) {
            $fail('Aturan pengulangan tidak valid.');
        }
    }

    /**
     * Pesan galat validasi `data` (Bahasa Indonesia, tanpa nama kolom mentah). Dipakai bersama semua entitas.
     *
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'required' => 'Isian ini wajib diisi.',
            'string' => 'Isian harus berupa teks.',
            'integer' => 'Isian harus berupa angka bulat.',
            'boolean' => 'Isian harus benar atau salah.',
            'in' => 'Pilihan tidak dikenal.',
            'uuid' => 'ID tidak valid.',
            'date' => 'Format waktu tidak valid.',
            'date_format' => 'Format tanggal atau jam tidak valid.',
            'regex' => 'Format isian tidak valid.',
            'url' => 'Tautan harus diawali http:// atau https://.',
            'between' => 'Nilai harus di antara :min dan :max.',
            'max' => 'Isian terlalu panjang atau terlalu besar (maksimal :max).',
            'different' => 'Jam bangun tidak boleh sama dengan jam tidur.',
            'json' => 'Aturan pengulangan tidak valid.',
            'after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
            'ended_at.after_or_equal' => 'Waktu selesai tidak boleh sebelum waktu mulai.',
        ];
    }
}
