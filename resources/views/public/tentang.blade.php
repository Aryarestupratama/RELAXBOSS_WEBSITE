@extends('layouts.public')

@section('title', 'Tentang RelaxBoss')
@section('description', 'RelaxBoss membantu mahasiswa mengenali dan mengelola stres lewat asesmen, mood tracker, dan RelaxMate, teman bicara berbasis AI.')

@php
    // Klaim kampus, acara, dan tim hanya dari config (RULE-049). Bagian kosong disembunyikan.
    $collaboration = (string) ($about['collaboration'] ?? '');
    $award = (array) ($about['award'] ?? []);
    $awardText = filled($award['title'] ?? null)
        ? $award['title'].(filled($award['event'] ?? null) ? ', '.trim($award['event'].' '.($award['year'] ?? '')) : '').'.'
        : '';
    $events = array_values(array_filter((array) ($about['events'] ?? []), fn ($event): bool => filled($event['title'] ?? null)));
    $teamGroups = array_values(array_filter($team, fn ($group): bool => count((array) ($group['members'] ?? [])) > 0));

    $principles = [
        'Bukan diagnosis' => 'Hasil asesmen adalah gambaran awal untuk membantumu mengenali kondisi, bukan penilaian medis.',
        'Privasi dijaga' => 'Isi catatan dan percakapanmu dienkripsi, dan tinjauan kualitas dilakukan tanpa identitasmu.',
        'Ada jalan ke profesional' => 'Selalu ada arahan dan kontak bantuan bila kamu butuh pendampingan lebih lanjut.',
    ];
    // Placeholder foto acara (bergiliran) sampai `image` diisi di config.
    $tones = ['bg-mood-2/30', 'bg-mood-4/30', 'bg-mood-3/25', 'bg-soft-lavender/70'];

    $wrap = 'mx-auto max-w-6xl px-4';
    $thumb = 'relative block w-full shrink-0 cursor-pointer overflow-hidden rounded-2xl bg-card';
    $expand = 'absolute right-2 bottom-2 grid size-8 place-items-center rounded-full bg-card/90 text-primary';
    $h2 = 'text-h2! leading-tight font-extrabold! tracking-tight';
@endphp

@section('content')
    <div class="bg-background pb-8 md:pb-12">
        {{-- 1. Judul dan foto tim: foto dari public/images/about/tim.webp, placeholder bila tidak ada --}}
        <section class="{{ $wrap }} pt-8 text-center md:pt-12" aria-labelledby="judul-tentang">
            <h1 id="judul-tentang" data-load class="text-h1 leading-[1.2] font-extrabold tracking-tight text-balance">Kami juga pernah burnout.</h1>
            <p data-load class="mx-auto mt-4 max-w-xl text-base text-text-secondary md:mt-6">RelaxBoss lahir dari pengalaman kuliah yang menumpuk, dan dari keinginan supaya mahasiswa lain punya tempat untuk berhenti sebentar.</p>
            @if (file_exists(public_path('images/about/tim.webp')))
                <img src="{{ asset('images/about/tim.webp') }}" alt="Foto tim RelaxBoss" width="1280" height="960" class="mt-6 aspect-[4/3] w-full rounded-3xl object-cover object-[center_10%] md:mt-12 md:aspect-auto md:h-[36rem]">
            @else
                <div class="mt-6 grid h-40 place-items-center rounded-3xl border border-border bg-surface-alt text-sm text-text-muted md:mt-12 md:h-[28rem]">Foto tim RelaxBoss</div>
            @endif
        </section>

        {{-- 2. Kutipan dan cerita --}}
        <section class="{{ $wrap }} mt-14 grid gap-5 md:mt-24 md:grid-cols-2 md:gap-12" aria-label="Cerita awal">
            <blockquote class="text-h2 leading-tight font-extrabold tracking-tight">&ldquo;Anda yang mengendalikan stres, bukan sebaliknya.&rdquo;</blockquote>
            <p class="text-text-secondary text-base">Pertanyaannya sederhana: gimana kalau mahasiswa bisa mengenali stresnya lebih awal, tanpa biaya dan tanpa rasa canggung? Dari situ RelaxBoss dibuat.</p>
        </section>

        {{-- 3. Tentang nama --}}
        <section class="{{ $wrap }} mt-14 grid gap-6 md:mt-24 md:grid-cols-2 md:gap-12" aria-label="Arti nama RelaxBoss">
            @foreach (['Relax' => 'Ajakan untuk tenang.', 'Boss' => 'Pengingat bahwa kamu yang pegang kendali.'] as $word => $meaning)
                <div class="border-t border-border pt-6 md:pt-8">
                    <h2 class="text-h1! leading-none font-extrabold! tracking-tight">{{ $word }}</h2>
                    <p class="mt-4 text-text-secondary md:mt-6 text-base">{{ $meaning }}</p>
                </div>
            @endforeach
        </section>

        {{-- 4. Kampus dan penghargaan --}}
        @if ($collaboration !== '' || $awardText !== '')
            <section class="{{ $wrap }} mt-14 md:mt-24" aria-labelledby="judul-kampus">
                <div class="grid items-center gap-6 rounded-3xl bg-soft-lavender p-6 md:p-16 {{ $awardText !== '' ? 'md:grid-cols-[3fr_2fr] md:gap-0' : '' }}">
                    <div class="md:pr-10">
                        <h2 id="judul-kampus" class="{{ $h2 }}">Dibangun bersama kampus.</h2>
                        @if ($collaboration !== '')
                            <p class="mt-4 max-w-lg text-text-secondary text-base">{{ $collaboration }}</p>
                        @endif
                    </div>
                    @if ($awardText !== '')
                        <div class="flex flex-col gap-4 md:flex-row md:items-center md:gap-6 md:border-l md:border-primary/15 md:pl-10">
                            <p class="text-h3 leading-snug font-bold md:flex-1">{{ $awardText }}</p>
                            @if (filled($award['image'] ?? null))
                                <button type="button" class="{{ $thumb }} h-48 border border-border md:h-40 md:w-60" aria-label="Perbesar foto {{ $awardText }}"
                                    data-media="{{ json_encode(['images' => [asset('images/about/'.$award['image'])]]) }}" data-media-title="{{ $awardText }}">
                                    <img src="{{ asset('images/about/'.$award['image']) }}" alt="Tim RelaxBoss dengan medali emas" loading="lazy" class="size-full object-cover object-[center_75%]">
                                    <span class="{{ $expand }}"><x-icon name="maximize" class="size-4" /></span>
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- 5. Jejak --}}
        @if (count($events) > 0)
            <section class="{{ $wrap }} mt-12 md:mt-24" aria-labelledby="judul-jejak">
                <h2 id="judul-jejak" class="{{ $h2 }}">Jejak RelaxBoss</h2>
                <ul class="mt-5 border-t border-border md:mt-10">
                    @foreach ($events as $event)
                        @php $meta = implode(' · ', array_filter([$event['date'] ?? null, $event['place'] ?? null])); @endphp
                        <li class="flex flex-col gap-4 border-b border-border py-5 md:flex-row md:gap-8 md:py-10">
                            @php $images = array_map(fn ($file): string => asset('images/about/'.$file), (array) ($event['images'] ?? [])); @endphp
                            @if (filled($event['video'] ?? null))
                                <button type="button" class="{{ $thumb }} h-48 md:h-36 md:w-64" aria-label="Putar video {{ $event['title'] }}"
                                    data-media="{{ json_encode(['video' => asset('videos/'.$event['video']), 'poster' => asset('videos/'.$event['poster'])]) }}" data-media-title="{{ $event['title'] }}" data-media-date="{{ $event['date'] }}">
                                    <img src="{{ asset('videos/'.$event['poster']) }}" alt="" loading="lazy" class="size-full object-cover">
                                    <span class="absolute inset-0 m-auto grid size-12 place-items-center rounded-full bg-primary/85 text-on-primary"><x-icon name="play" class="size-5 fill-current" /></span>
                                    <span class="absolute right-2 bottom-2 rounded-full bg-primary/85 px-2 py-0.5 text-xs text-on-primary">{{ $event['duration'] }}</span>
                                </button>
                            @elseif (count($images) > 0)
                                <button type="button" class="{{ $thumb }} h-56 md:h-44 md:w-64" aria-label="Perbesar foto {{ $event['title'] }}"
                                    data-media="{{ json_encode(['images' => $images]) }}" data-media-title="{{ $event['title'] }}" data-media-date="{{ $event['date'] }}">
                                    <img src="{{ $images[0] }}" alt="" loading="lazy" class="size-full object-cover {{ $event['position'] ?? '' }}">
                                    <span class="{{ $expand }}"><x-icon name="maximize" class="size-4" /></span>
                                </button>
                            @else
                                <span class="h-48 w-full shrink-0 rounded-2xl md:h-44 md:w-64 {{ $tones[$loop->index % 4] }}" aria-hidden="true"></span>
                            @endif
                            <div class="min-w-0">
                                @if ($meta !== '')
                                    <p class="text-sm text-text-muted">{{ $meta }}</p>
                                @endif
                                <h3 class="mt-2 text-h3! leading-snug font-bold!">{{ $event['title'] }}</h3>
                                @if (filled($event['description'] ?? null))
                                    <p class="mt-3 text-text-secondary">{{ $event['description'] }}</p>
                                @endif
                                @if (filled($event['role'] ?? null))
                                    <p class="mt-3 text-text-secondary"><span class="font-bold text-primary">Peran RelaxBoss:</span> {{ $event['role'] }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- 6. Yang dijaga --}}
        <section class="{{ $wrap }} mt-12 md:mt-24" aria-labelledby="judul-jaga">
            <h2 id="judul-jaga" class="{{ $h2 }}">Yang kami jaga.</h2>
            <ul class="mt-5 grid divide-y divide-border border-t border-border md:mt-10 md:grid-cols-3 md:divide-x md:divide-y-0">
                @foreach ($principles as $name => $text)
                    <li class="py-5 md:px-8 md:py-8 md:first:pl-0 md:last:pr-0">
                        <h3 class="text-h3! font-bold!">{{ $name }}</h3>
                        <p class="mt-3 text-text-secondary">{{ $text }}</p>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- 7. Tim --}}
        @if (count($teamGroups) > 0)
            <section class="{{ $wrap }} mt-10 md:mt-24" aria-labelledby="judul-tim">
                <h2 id="judul-tim" class="{{ $h2 }}">Orang-orang di baliknya.</h2>
                <div class="mt-5 divide-y divide-border border-y border-border md:mt-10">
                    @foreach ($teamGroups as $group)
                        <section class="grid gap-3 py-6 md:grid-cols-[1fr_2fr] md:gap-12 md:py-10">
                            <div>
                                <h3 class="text-h3! font-bold!">{{ $group['title'] }}</h3>
                                @if (filled($group['description'] ?? null))
                                    <p class="mt-2 text-text-secondary">{{ $group['description'] }}</p>
                                @endif
                            </div>
                            <ul class="divide-y divide-border/70">
                                @foreach ($group['members'] as $member)
                                    <li class="flex flex-col gap-1 py-4 first:pt-2 last:pb-0 md:flex-row md:items-center md:justify-between md:gap-6 md:first:pt-0">
                                        <span class="font-bold text-base">{{ $member['name'] }}</span>
                                        <span class="text-sm text-text-secondary md:max-w-[50%] md:shrink-0 md:text-right md:text-base">{{ $member['role'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 8. Ajakan akhir --}}
        <section class="{{ $wrap }} mt-10 md:mt-24" aria-labelledby="judul-coba">
            <div class="flex flex-col items-center gap-4 rounded-3xl bg-soft-lavender p-6 text-center md:flex-row md:gap-8 md:p-16 md:text-left">
                <img src="{{ asset('images/mood/blob-tenang.webp') }}" width="512" height="426" alt="" loading="lazy" class="h-auto w-30 shrink-0 md:w-31 lg:w-42.5">
                <h2 id="judul-coba" class="{{ $h2 }} md:flex-1">Mau coba pelan-pelan?</h2>
                <x-account-cta label="Buat akun gratis" class="w-full rounded-full! px-8 md:w-auto" />
            </div>
        </section>
    </div>

    {{-- Penampil foto dan video (resources/js/lib/mediaViewer.ts) --}}
    @php $round = 'grid size-11 shrink-0 cursor-pointer place-items-center rounded-full bg-on-primary/15 text-on-primary hover:bg-on-primary/25'; @endphp
    <dialog data-viewer aria-labelledby="viewer-judul" class="m-0 h-dvh max-h-none w-full max-w-none flex-col items-center justify-center bg-transparent p-4 text-on-primary backdrop:bg-primary/85 open:flex">
        <button type="button" data-viewer-close class="{{ $round }} absolute top-4 right-4 md:top-8 md:right-8" aria-label="Tutup"><x-icon name="x" class="size-5" /></button>

        <div class="relative flex w-full max-w-[60rem] flex-col items-center gap-4">
            <img data-viewer-image src="" alt="" class="max-h-[70dvh] max-w-full rounded-2xl object-contain" hidden>

            <div data-viewer-player class="w-full overflow-hidden rounded-2xl border border-on-primary/15 bg-primary" hidden>
                <video data-viewer-video playsinline preload="metadata" class="h-[60dvh] w-full cursor-pointer object-contain"></video>
                <div class="flex items-center gap-3 px-3 py-2">
                    <button type="button" data-viewer-play class="{{ $round }} size-9!" aria-label="Putar">
                        <span data-icon-play><x-icon name="play" class="size-4" /></span>
                        <span data-icon-pause hidden><x-icon name="pause" class="size-4" /></span>
                    </button>
                    <span data-viewer-time class="text-xs tabular-nums whitespace-nowrap">00:00 / 00:00</span>
                    <input type="range" data-viewer-seek min="0" max="100" step="0.1" value="0" class="h-1 min-w-0 flex-1 cursor-pointer accent-soft-lavender" aria-label="Posisi video">
                    <button type="button" data-viewer-mute class="{{ $round }} size-9!" aria-label="Matikan suara" aria-pressed="false">
                        <span data-icon-sound><x-icon name="volume-2" class="size-4" /></span>
                        <span data-icon-muted hidden><x-icon name="volume-x" class="size-4" /></span>
                    </button>
                    <button type="button" data-viewer-full class="{{ $round }} size-9!" aria-label="Layar penuh"><x-icon name="maximize" class="size-4" /></button>
                </div>
            </div>

            <div data-viewer-nav class="flex items-center gap-4" hidden>
                <button type="button" data-viewer-prev class="{{ $round }} md:absolute md:top-1/2 md:left-0 md:-translate-y-1/2" aria-label="Foto sebelumnya"><x-icon name="chevron-left" class="size-5" /></button>
                <span data-viewer-count class="text-sm" aria-live="polite"></span>
                <button type="button" data-viewer-next class="{{ $round }} md:absolute md:top-1/2 md:right-0 md:-translate-y-1/2" aria-label="Foto berikutnya"><x-icon name="chevron-right" class="size-5" /></button>
            </div>

            <div class="text-center">
                <p id="viewer-judul" data-viewer-title class="text-base font-bold"></p>
                <p data-viewer-date class="mt-1 text-sm text-on-primary/75"></p>
            </div>
        </div>
    </dialog>
@endsection
