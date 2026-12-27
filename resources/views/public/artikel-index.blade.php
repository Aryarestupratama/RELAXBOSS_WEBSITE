@extends('layouts.public')

@php
    // Halaman hasil pencarian tidak diindeks dan berkanonik ke daftar biasa (hindari konten tipis ganda).
    $searching = $searchTerm !== '';
    $canonical = url('/artikel').'?'.http_build_query(array_filter([
        'kategori' => $activeCategory,
        'page' => ! $searching && $articles->currentPage() > 1 ? $articles->currentPage() : null,
    ]));
    $canonical = rtrim($canonical, '?');
    $title = $activeCategoryLabel ? 'Artikel '.$activeCategoryLabel.' | RelaxBoss' : 'Artikel | RelaxBoss';
    $tab = 'inline-flex min-h-11 items-center border-b-2 border-transparent text-[0.9375rem] font-medium whitespace-nowrap md:text-base text-text-secondary transition-colors hover:text-primary aria-[current=page]:border-primary aria-[current=page]:font-bold aria-[current=page]:text-primary';
    // Tab kategori menjaga kata kunci yang sedang dicari; "Hapus pencarian" menjaga kategori.
    $withTerm = function (?string $kategori) use ($searchTerm): string {
        $query = http_build_query(array_filter(['kategori' => $kategori, 'q' => $searchTerm]));

        return url('/artikel').($query !== '' ? '?'.$query : '');
    };
    $clearUrl = $activeCategory ? url('/artikel').'?kategori='.$activeCategory : url('/artikel');
    $emptyTitle = $searching
        ? 'Belum ada artikel yang cocok dengan “'.$searchTerm.'”.'
        : ($activeCategory ? 'Belum ada artikel untuk kategori ini.' : 'Artikel sedang disiapkan.');
    // Halaman pertama menonjolkan satu artikel; sisanya (dan halaman berikutnya) berupa baris.
    $featured = $articles->currentPage() === 1 ? $articles->first() : null;
    $rows = $articles->getCollection()->skip($featured ? 1 : 0)->values();
    // Gambar masih placeholder (artikel belum punya gambar).
    $tones = ['bg-soft-lavender/60', 'bg-mood-2/30', 'bg-mood-4/30', 'bg-mood-3/25'];
@endphp

@section('title', $title)
@section('description', 'Bacaan singkat seputar kesehatan mental untuk mahasiswa. Ditulis dengan bahasa sederhana, bukan diagnosis dan bukan pengganti konsultasi profesional.')
@section('canonical', e($canonical))

@if ($searching)
    @push('head')
        <meta name="robots" content="noindex, follow">
    @endpush
@endif

@section('content')
    <div class="bg-background">
        <div class="mx-auto max-w-6xl px-4 pt-10 pb-14 md:pt-20 md:pb-20">
            {{-- 1. Judul, tab kategori, dan pencarian --}}
            <h1 data-load class="max-w-xs text-[2.25rem] leading-[1.2] font-extrabold tracking-tight sm:max-w-none md:text-[3.5rem]">Bacaan buat hari yang berat.</h1>
            <p data-load class="mt-4 max-w-sm text-base text-text-secondary sm:max-w-none md:text-lg">Pendek, gampang dipahami, dan bisa dibaca pelan-pelan.</p>

            <div class="mt-6 flex flex-col gap-3 border-b border-border pb-5 md:mt-12 md:flex-row md:items-center md:justify-between md:gap-6">
                <nav aria-label="Kategori artikel" class="min-w-0 overflow-x-auto">
                    <ul class="flex gap-3 min-[390px]:gap-4 md:gap-6">
                        <li><a href="{{ $withTerm(null) }}" @if ($activeCategory === null) aria-current="page" @endif class="{{ $tab }}">Semua</a></li>
                        @foreach ($categories as $category)
                            <li><a href="{{ $withTerm($category['value']) }}" @if ($activeCategory === $category['value']) aria-current="page" @endif class="{{ $tab }}">{{ $category['label'] }}</a></li>
                        @endforeach
                    </ul>
                </nav>
                {{-- GET, tanpa JS: Enter mengirim. Kategori yang aktif ikut terkirim. --}}
                <form method="GET" action="{{ url('/artikel') }}" role="search" class="shrink-0 md:w-64">
                    @if ($activeCategory)
                        <input type="hidden" name="kategori" value="{{ $activeCategory }}">
                    @endif
                    <label for="cari-artikel" class="sr-only">Cari bacaan</label>
                    <input id="cari-artikel" type="search" name="q" value="{{ $searchTerm }}" enterkeyhint="search"
                           maxlength="{{ config('relaxboss.limits.articles_search_max_chars') }}" autocomplete="off" placeholder="Cari bacaan"
                           class="min-h-11 w-full rounded-full border border-border bg-card px-4 text-base text-text placeholder:text-text-muted md:text-sm">
                    <button type="submit" class="sr-only">Cari</button>
                </form>
            </div>

            {{-- 2. Daftar artikel --}}
            @if ($articles->isEmpty())
                <div class="mx-auto mt-10 max-w-xl rounded-3xl bg-card px-5 py-8 shadow-lift">
                    <x-empty-state icon="newspaper" :title="$emptyTitle">
                        @if ($searching)
                            <x-button-link href="{{ $clearUrl }}" class="rounded-full! px-6 text-sm">Hapus pencarian</x-button-link>
                        @elseif ($activeCategory)
                            <x-button-link href="{{ url('/artikel') }}" class="rounded-full! px-6 text-sm">Lihat semua artikel</x-button-link>
                        @else
                            <x-button-link href="{{ url('/') }}" class="rounded-full! px-6 text-sm">Kembali ke Beranda</x-button-link>
                        @endif
                    </x-empty-state>
                </div>
            @else
                @if ($searching)
                    <p role="status" class="mt-4 flex flex-wrap items-center justify-between gap-x-4 text-sm text-text-secondary">
                        <span>{{ $articles->total() }} artikel untuk “{{ $searchTerm }}”@if ($activeCategoryLabel) di kategori {{ $activeCategoryLabel }}@endif</span>
                        <a href="{{ $clearUrl }}" class="inline-flex min-h-11 items-center underline underline-offset-4 hover:text-primary">Hapus pencarian</a>
                    </p>
                @endif

                @if ($featured)
                    <article class="group relative grid items-center gap-5 border-b border-border py-10 md:grid-cols-2 md:gap-12 md:py-12">
                        <div class="h-56 rounded-3xl bg-mood-3/25 md:h-[21rem]" aria-hidden="true"></div>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-text-secondary">{{ $featured['category_label'] }}</p>
                            <h2 class="mt-3 text-[1.75rem] leading-tight font-extrabold tracking-tight md:text-4xl">
                                <a href="{{ url('/artikel/'.$featured['slug']) }}" class="text-text after:absolute after:inset-0 group-hover:underline">{{ $featured['title'] }}</a>
                            </h2>
                            <p class="mt-4 text-base text-text-secondary md:text-lg">{{ $featured['excerpt'] }}</p>
                            <p class="mt-4 text-sm text-text-muted">{{ $featured['reading_minutes'] }} menit baca</p>
                        </div>
                    </article>
                @endif

                <ul data-article-list class="grid md:grid-cols-2 md:gap-x-12">
                    @foreach ($rows as $item)
                        <li class="group relative flex min-w-0 gap-4 border-b border-border py-5 md:gap-5 md:py-7">
                            <span class="size-16 shrink-0 rounded-2xl md:size-20 {{ $tones[$loop->index % 4] }}" aria-hidden="true"></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-semibold text-text-secondary">{{ $item['category_label'] }}</p>
                                <h2 class="mt-1 text-base! leading-snug font-bold! md:text-lg!">
                                    <a href="{{ url('/artikel/'.$item['slug']) }}" class="text-text after:absolute after:inset-0 group-hover:underline">{{ $item['title'] }}</a>
                                </h2>
                                <p class="mt-1 truncate text-sm text-text-secondary">{{ $item['excerpt'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>

                {{-- Tanpa JS: tautan ke halaman berikutnya. Dengan JS (public.ts): baris ditambahkan di tempat. --}}
                @if ($articles->hasMorePages())
                    <div class="mt-12 text-center">
                        <a data-load-more href="{{ $articles->nextPageUrl() }}" class="inline-flex min-h-11 items-center rounded-full border border-primary px-8 font-semibold text-primary transition-colors hover:bg-primary hover:text-on-primary aria-busy:opacity-60">Muat lebih banyak</a>
                    </div>
                @endif
            @endif

            <p class="mt-8 text-sm text-text-secondary md:mt-10">Artikel di sini untuk edukasi, bukan pengganti konsultasi profesional.</p>
        </div>
    </div>
@endsection
