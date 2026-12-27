@extends('layouts.public')

@section('title', $article['seo_title'])
@section('description', $article['seo_description'])
@section('og_type', 'article')

@push('head')
    <meta property="article:published_time" content="{{ $article['published_atom'] }}">
    <meta property="article:modified_time" content="{{ $article['updated_atom'] }}">
    <script type="application/ld+json" nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">{!! $article['json_ld'] !!}</script>
@endpush

@section('content')
    {{-- Garis kemajuan baca (public.ts). --}}
    <div data-read-progress class="fixed inset-x-0 top-0 z-50 h-1 origin-left scale-x-0 bg-primary" aria-hidden="true"></div>

    <div class="bg-background">
        <div class="mx-auto max-w-[43rem] px-4 pt-6 pb-10 md:pt-12 md:pb-16">
            <article data-read-target>
                {{-- 1. Kepala --}}
                <a href="{{ url('/artikel') }}" class="group inline-flex min-h-11 items-center gap-3 text-sm font-medium text-text hover:text-nav-hover">
                    <span class="transition-transform group-hover:-translate-x-1" aria-hidden="true">&larr;</span>Semua artikel
                </a>
                <p data-load class="mt-2">
                    <a href="{{ url('/artikel').'?kategori='.$article['category'] }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-text-secondary hover:text-primary">{{ $article['category_label'] }}</a>
                </p>
                <h1 data-load class="mt-1 text-h1 leading-[1.2] font-extrabold tracking-tight text-primary">{{ $article['title'] }}</h1>
                @if ($article['is_demo'])
                    <p data-load class="mt-3 w-fit rounded-full bg-soft-peach px-3 py-1 text-xs font-medium text-text">Artikel contoh untuk pengembangan, bukan konten yang sebenarnya.</p>
                @endif
                <p data-load class="mt-4 text-base leading-7 text-text-secondary md:text-lg md:leading-8">{{ $article['excerpt'] }}</p>
                <p data-load class="mt-5 text-sm text-text-secondary">
                    {{ $article['author'] }} · <time datetime="{{ $article['published_iso'] }}">{{ $article['published_label'] }}</time>
                    @if ($article['updated_label']) · Diperbarui {{ $article['updated_label'] }} @endif
                    · {{ $article['reading_minutes'] }} menit baca
                </p>
                <div class="mt-6 h-1 w-16 rounded-full bg-mood-3/40" aria-hidden="true"></div>

                {{-- 2. Isi --}}
                <x-article-prose :html="$article['html']" class="mt-8 md:mt-10" />
            </article>

            {{-- 3. Bantuan segera (RULE-049) --}}
            <aside class="mt-10 rounded-3xl bg-mood-3/20 p-5 md:mt-12 md:p-8" aria-labelledby="judul-bantuan">
                <h2 id="judul-bantuan" class="text-h3 font-bold text-primary">Jika membutuhkan bantuan segera</h2>
                <p class="mt-3 leading-7 text-text-secondary">Jika kamu atau orang lain berada dalam bahaya langsung, hubungi layanan darurat setempat atau pergi ke fasilitas kesehatan terdekat. Cari orang tepercaya yang dapat menemani dan membantu mengakses pertolongan.</p>
                <a href="{{ url('/konsultasi') }}" class="mt-3 inline-flex min-h-11 items-center font-semibold text-primary underline underline-offset-8 hover:text-nav-hover">Lihat kontak bantuan</a>
            </aside>

            @if ($assessment)
                <div class="mt-6 flex flex-col gap-4 rounded-3xl border border-border p-5 sm:flex-row sm:items-center md:px-8">
                    <div class="flex-1">
                        <h2 class="text-base font-bold text-primary">Ingin mengenali kondisimu?</h2>
                        <p class="mt-1 text-sm text-text-secondary">Coba asesmen {{ $assessment['name'] }} untuk gambaran awal. Hasilnya bukan diagnosis.</p>
                    </div>
                    <x-button-link href="{{ url('/asesmen/'.$assessment['slug']) }}" class="rounded-full! px-6 text-sm">Lihat asesmen</x-button-link>
                </div>
            @endif

            {{-- 4. Referensi dan catatan --}}
            @if ($article['references'])
                <section class="mt-10 border-t border-border pt-6 md:mt-12" aria-labelledby="judul-referensi">
                    <h2 id="judul-referensi" class="text-sm font-semibold text-text-secondary">Referensi</h2>
                    <div class="text-sm text-text-secondary [&_a]:underline [&_a]:underline-offset-4 [&_a]:hover:text-primary [&_li]:mt-2 [&_ol]:mt-1 [&_ol]:list-decimal [&_ol]:pl-5 [&_p]:mt-2 [&_ul]:mt-1 [&_ul]:list-disc [&_ul]:pl-5">{!! $article['references'] !!}</div>
                </section>
            @endif
            <p class="mt-8 text-sm text-text-secondary">Artikel ini untuk edukasi, bukan diagnosis.</p>

            {{-- 5. Lanjut baca --}}
            @if ($related->isNotEmpty())
                <section class="mt-10 border-t border-border pt-8 md:mt-20 md:pt-12" aria-labelledby="artikel-lain">
                    <h2 id="artikel-lain" class="text-h2 font-extrabold tracking-tight text-primary">Lanjut baca</h2>
                    <ul class="mt-6 border-t border-border">
                        @foreach ($related->take(2) as $item)
                            <li class="group relative border-b border-border py-5 md:py-6">
                                <x-article-category :category="$item['category']" :label="$item['category_label']" />
                                <h3 class="mt-2 text-base leading-snug font-bold! md:text-h3">
                                    <a href="{{ url('/artikel/'.$item['slug']) }}" class="text-primary after:absolute after:inset-0 group-hover:underline">{{ $item['title'] }}</a>
                                </h3>
                                <p class="mt-2 line-clamp-2 text-sm text-text-secondary">{{ $item['excerpt'] }}</p>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
@endsection
