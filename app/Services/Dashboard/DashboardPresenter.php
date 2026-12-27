<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Models\Article;
use App\Models\MoodEntry;
use App\Models\User;
use App\Services\Assessment\AttemptPresenter;
use App\Support\Wib;
use Illuminate\Support\Str;

/**
 * Menyusun data Dashboard (SCR-011): wajah mood minggu ini, Asesmen terakhir, dan satu bacaan.
 * Data pengguna lewat relasi pemilik (RULE-033). Catatan mood tidak ditampilkan di sini.
 */
final class DashboardPresenter
{
    public function __construct(private readonly AttemptPresenter $attempts) {}

    /**
     * @return array{first_name: string, week: list<array{day: string, level: int|null, is_today: bool}>, last_attempt: array<string, mixed>|null, article: array{slug: string, title: string}|null}
     */
    public function page(User $user): array
    {
        $attempt = $user->assessmentAttempts()
            ->with('assessment')
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->first();

        $article = Article::query()
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->first();

        return [
            'first_name' => (string) Str::of($user->name)->trim()->before(' '),
            'week' => $this->week($user),
            'last_attempt' => $attempt === null ? null : $this->attempts->summary($attempt),
            'article' => $article === null ? null : ['slug' => $article->slug, 'title' => $article->title],
        ];
    }

    /**
     * Senin sampai Minggu pada minggu berjalan (WIB). Hari tanpa catatan bernilai null.
     *
     * @return list<array{day: string, level: int|null, is_today: bool}>
     */
    private function week(User $user): array
    {
        $now = Wib::now();
        $monday = $now->startOfDay()->subDays($now->dayOfWeekIso - 1);

        $entries = $user->moodEntries()
            ->where('entry_date', '>=', $monday->format('Y-m-d'))
            ->get()
            ->groupBy(static fn (MoodEntry $entry): string => $entry->entry_date->format('Y-m-d'));

        $week = [];
        foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $offset => $label) {
            $key = $monday->addDays($offset)->format('Y-m-d');
            $day = $entries->get($key);

            $week[] = [
                'day' => $label,
                'level' => $day === null ? null : (int) round((float) $day->avg(static fn (MoodEntry $entry): int => $entry->mood->value)),
                'is_today' => $key === $now->format('Y-m-d'),
            ];
        }

        return $week;
    }
}
