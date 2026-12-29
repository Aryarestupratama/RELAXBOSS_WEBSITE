<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Actions\Mood\UpdateMoodEntry;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexMoodJournalRequest;
use App\Http\Requests\App\UpdateMoodEntryRequest;
use App\Services\Mood\MoodJournal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Buku harian: membaca, mengubah, dan menghapus catatan. Entri dicari lewat relasi pemilik, jadi milik orang lain
 * menghasilkan 404. Isi catatan tidak pernah masuk log.
 */
final class MoodJournalController extends Controller
{
    public function index(IndexMoodJournalRequest $request, MoodJournal $journal): Response
    {
        return Inertia::render('App/Mood/Journal', $journal->page(
            $request->user(),
            $request->before(),
            (int) config('relaxboss.limits.mood_journal_per_page'),
        ));
    }

    /** Ruang tulis dalam mode ubah: kertas berisi catatan yang ada. Mengubah tidak memakai jatah catatan harian. */
    public function edit(Request $request, string $entry, MoodJournal $journal): Response
    {
        $model = $request->user()->moodEntries()->findOrFail($entry);
        $limit = (int) config('relaxboss.limits.mood_per_day');

        return Inertia::render('App/Mood/Write', [
            'limit' => $limit,
            'remaining' => $limit,
            'note_max_chars' => (int) config('relaxboss.limits.mood_note_max_chars'),
            'initial_mood' => null,
            'initial_arousal' => null,
            'editing' => $journal->entry($model),
        ]);
    }

    public function update(UpdateMoodEntryRequest $request, string $entry, UpdateMoodEntry $action): RedirectResponse
    {
        $model = $request->user()->moodEntries()->findOrFail($entry);

        $action->handle($model, $request->validated());

        return redirect()->route('app.mood.journal')->with('status', 'mood-updated');
    }

    /** Hapus permanen; ikut mengubah hitungan batas harian dan grafik. */
    public function destroy(Request $request, string $entry): RedirectResponse
    {
        $request->user()->moodEntries()->findOrFail($entry)->delete();

        return redirect()->route('app.mood.journal')->with('status', 'mood-deleted');
    }
}
