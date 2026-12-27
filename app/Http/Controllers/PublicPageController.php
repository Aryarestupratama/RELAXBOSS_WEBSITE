<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Assessment;
use App\Services\Article\PublicArticlePresenter;
use App\Services\Assessment\PublicAssessmentPresenter;
use Illuminate\Contracts\View\View;

/**
 * Halaman Publik (Blade, dirender di server). FR-020, FR-022.
 */
class PublicPageController extends Controller
{
    /** SCR-001 */
    public function home(PublicAssessmentPresenter $assessments, PublicArticlePresenter $articles): View
    {
        return view('public.beranda', [
            'assessments' => Assessment::query()
                ->publiclyListed()
                ->with('questions:id,assessment_id,sub_scale')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->limit(2)
                ->get()
                ->map(fn (Assessment $assessment): array => $assessments->listItem($assessment)),
            'articles' => Article::query()
                ->published()
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit(3)
                ->get()
                ->map(fn (Article $article): array => $articles->listItem($article)),
        ]);
    }

    /** SCR-004 */
    public function about(): View
    {
        return view('public.tentang', [
            'about' => (array) config('relaxboss.about'),
            'team' => (array) config('relaxboss.team'),
        ]);
    }

    /** SCR-005. Kontak hanya dari config (OQ-3), tidak pernah ditulis di view. */
    public function consultation(): View
    {
        return view('public.konsultasi', [
            'contacts' => (array) config('relaxboss.crisis_contacts'),
        ]);
    }

    /** SCR-006 */
    public function privacy(): View
    {
        return view('public.privasi', [
            'backupDays' => (int) config('relaxboss.backup.retention_days'),
        ]);
    }

    /** SCR-006 */
    public function terms(): View
    {
        return view('public.ketentuan');
    }
}
