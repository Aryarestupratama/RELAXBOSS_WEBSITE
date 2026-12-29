<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Actions\Mood\CreateMoodEntry;
use App\Enums\ArousalInput;
use App\Enums\MoodLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\StoreMoodEntryRequest;
use App\Services\Mood\MoodPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Mood Tracker. Semua data lewat relasi pemilik. */
final class MoodController extends Controller
{
    /** Input, entri hari ini, grafik 7 dan 30 hari. */
    public function index(Request $request, MoodPresenter $presenter): Response
    {
        return Inertia::render('App/Mood/Index', $presenter->page($request->user()));
    }

    /** Halaman menulis catatan. Mood dan tenaga boleh dibawa lewat query; nilai tidak valid diabaikan. */
    public function write(Request $request, MoodPresenter $presenter): Response
    {
        $mood = $request->query('mood');
        $arousal = $request->query('arousal_input');

        return Inertia::render('App/Mood/Write', [
            ...$presenter->quota($request->user()),
            'note_max_chars' => (int) config('relaxboss.limits.mood_note_max_chars'),
            // Query berupa larik (mis. `mood[]=1`) atau nilai asing diabaikan.
            'editing' => null,
            'initial_mood' => is_string($mood) ? MoodLevel::tryFrom((int) $mood)?->value : null,
            'initial_arousal' => is_string($arousal) ? ArousalInput::tryFrom($arousal)?->value : null,
        ]);
    }

    /**
     * Membuat catatan mood. Bila batas harian tercapai, galat dikembalikan ke halaman asal agar tulisan tidak
     * hilang.
     */
    public function store(StoreMoodEntryRequest $request, CreateMoodEntry $action): RedirectResponse
    {
        $validated = $request->validated();

        $entry = $action->handle(
            $request->user(),
            MoodLevel::from((int) $validated['mood']),
            isset($validated['arousal_input']) ? ArousalInput::from((string) $validated['arousal_input']) : null,
            isset($validated['note']) ? (string) $validated['note'] : null,
        );

        if ($entry === null) {
            $limit = (int) config('relaxboss.limits.mood_per_day');

            return back()->withErrors([
                'mood' => "Kamu sudah mencatat {$limit} kali hari ini. Besok kamu bisa mencatat lagi.",
            ]);
        }

        return redirect()->route('app.mood.index')->with('status', 'mood-saved');
    }
}
