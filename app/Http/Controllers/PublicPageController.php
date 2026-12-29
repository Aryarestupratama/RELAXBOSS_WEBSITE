<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Assessment;
use App\Services\Article\PublicArticlePresenter;
use App\Services\Assessment\PublicAssessmentPresenter;
use Illuminate\Contracts\View\View;

/** Halaman publik yang dirender di server. */
class PublicPageController extends Controller
{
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

    public function about(): View
    {
        return view('public.tentang', [
            'about' => (array) config('relaxboss.about'),
            'team' => (array) config('relaxboss.team'),
        ]);
    }

    /** Kontak hanya dari config, tidak pernah ditulis di view. */
    public function consultation(): View
    {
        return view('public.konsultasi', [
            'contacts' => (array) config('relaxboss.crisis_contacts'),
        ]);
    }

    public function privacy(): View
    {
        return view('public.privasi', [
            'backupDays' => (int) config('relaxboss.backup.retention_days'),
        ]);
    }

    public function terms(): View
    {
        return view('public.ketentuan');
    }
}
