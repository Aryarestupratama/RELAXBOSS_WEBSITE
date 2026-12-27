@props(['title', 'intro', 'toc', 'active', 'updated', 'summary' => []])
@php
    // Kerangka halaman hukum Publik (Ketentuan, Privasi): kepala di tengah, ringkasan tiga kolom, daftar isi, bagian bergaris.
    // Hanya token (RULE-050). Gerak memakai penanda data-* halaman Publik lain.
    $docs = ['ketentuan' => 'Ketentuan', 'privasi' => 'Privasi'];
    $other = $active === 'ketentuan' ? 'privasi' : 'ketentuan';
    $otherLink = ['ketentuan' => 'Baca ketentuan penggunaan', 'privasi' => 'Baca kebijakan privasi'][$other];
    $label = 'text-xs font-semibold tracking-[0.14em] text-text-secondary uppercase';
@endphp

<div class="bg-background">
    <div class="mx-auto max-w-6xl px-4 pt-6 pb-8 md:pt-12 md:pb-12">
        {{-- 1. Kepala: pilihan dokumen, judul, pengantar, tanggal --}}
        <header class="text-center">
            <nav data-load aria-label="Dokumen hukum">
                <ul data-slide="pill" data-slide-name="legal" class="inline-flex items-center divide-x divide-border [view-transition-name:legal-tabs]">
                    @foreach ($docs as $key => $name)
                        <li class="px-2">
                            <a href="{{ url('/'.$key) }}" @if ($key === $active) aria-current="page" @endif
                               class="inline-flex min-h-11 items-center text-sm text-text-secondary transition-colors hover:text-nav-hover">
                                <span data-pill class="rounded-full px-3.5 py-1 {{ $key === $active ? 'bg-soft-lavender font-semibold text-text' : '' }}">{{ $name }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
            <h1 id="judul-hukum" data-load class="mt-4 text-h1 leading-[1.2] font-extrabold tracking-tight text-balance">{{ $title }}</h1>
            <p data-load class="mx-auto mt-4 max-w-xl text-base leading-relaxed text-text-secondary">{{ $intro }}</p>
            <p data-load class="mt-4 text-xs text-text-muted md:text-sm">Diperbarui {{ $updated }}</p>
        </header>

        {{-- 2. Ringkasan: menumpuk di HP, tiga kolom di layar lebar --}}
        @if (count($summary) > 0)
            <section data-load class="mt-8 md:mt-16" aria-labelledby="ringkasan-hukum">
                <p id="ringkasan-hukum" class="{{ $label }} mb-3">Singkatnya</p>
                <ul class="divide-y divide-border border-y border-border md:grid md:grid-cols-3 md:divide-x md:divide-y-0">
                    @foreach ($summary as $point)
                        <li class="py-4 md:px-8 md:py-7 md:first:pl-0 md:last:pr-0">
                            <p class="text-base leading-snug font-bold text-text">{{ $point['title'] }}</p>
                            <p class="mt-1.5 text-sm leading-relaxed text-text-secondary md:mt-2 md:text-base">{{ $point['text'] }}</p>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- 3. Daftar isi (lipat di HP, menempel di >= 1024px) dan isi --}}
        <div class="mt-8 md:mt-16 lg:mt-24 lg:grid lg:grid-cols-[minmax(0,1fr)_minmax(0,42.5rem)] lg:items-start lg:gap-10">
            <details data-accordion class="group border-y border-border lg:hidden">
                <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between text-sm font-semibold text-text [&::-webkit-details-marker]:hidden">
                    Di halaman ini
                    <span class="rotate-90 transition-transform group-open:-rotate-90" aria-hidden="true"><x-icon name="chevron-right" class="size-4" /></span>
                </summary>
                <ul class="pb-3">
                    @foreach ($toc as $id => $name)
                        <li>
                            <a href="#{{ $id }}" class="flex min-h-11 items-center gap-3 text-sm text-text-secondary hover:text-nav-hover">
                                <span class="text-xs tabular-nums text-text-muted" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
                                <span>{{ $name }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </details>

            <nav aria-label="Di halaman ini" class="hidden max-w-68 lg:sticky lg:top-24 lg:block">
                <p class="{{ $label }} mb-4">Di halaman ini</p>
                <ul class="border-l border-border">
                    @foreach ($toc as $id => $name)
                        <li>
                            <a href="#{{ $id }}" data-toc-link
                               class="-ml-px flex items-baseline gap-3 border-l-2 border-transparent py-2 pl-4 text-sm leading-snug text-text-secondary transition-colors hover:text-nav-hover aria-[current=true]:border-primary aria-[current=true]:font-semibold aria-[current=true]:text-text">
                                <span class="text-xs font-normal tabular-nums text-text-muted" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
                                <span>{{ $name }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="min-w-0">
                {{ $slot }}

                <div data-reveal class="pt-8 md:pt-10">
                    <a href="{{ url('/'.$other) }}" class="inline-flex min-h-11 items-center text-base font-bold text-text underline underline-offset-4 transition-colors hover:text-nav-hover">{{ $otherLink }}</a>
                    @isset($after)
                        <div class="text-sm text-text-muted">{{ $after }}</div>
                    @endisset
                </div>
            </div>
        </div>
    </div>
</div>
