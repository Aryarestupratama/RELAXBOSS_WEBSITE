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
    $h2 = 'text-[1.75rem]! leading-tight font-extrabold! tracking-tight md:text-[2.5rem]!';
@endphp

@section('content')
    <div class="bg-background pb-12 md:pb-20">
        {{-- 1. Judul dan foto tim: taruh public/images/about/tim.webp untuk mengganti placeholder --}}
        <section class="{{ $wrap }} pt-8 text-center md:pt-20" aria-labelledby="judul-tentang">
            <h1 id="judul-tentang" data-load class="text-[2rem] leading-[1.2] font-extrabold tracking-tight text-balance md:text-[3.5rem]">Kami juga pernah burnout.</h1>
            <p data-load class="mx-auto mt-4 max-w-xl text-base text-text-secondary md:mt-6 md:text-lg">RelaxBoss lahir dari pengalaman kuliah yang menumpuk, dan dari keinginan supaya mahasiswa lain punya tempat untuk berhenti sebentar.</p>
            @if (file_exists(public_path('images/about/tim.webp')))
                <img src="{{ asset('images/about/tim.webp') }}" alt="Foto tim RelaxBoss" class="mt-6 h-40 w-full rounded-3xl object-cover md:mt-12 md:h-[28rem]">
            @else
                <div class="mt-6 grid h-40 place-items-center rounded-3xl border border-border bg-surface-alt text-sm text-text-muted md:mt-12 md:h-[28rem]">Foto tim RelaxBoss</div>
            @endif
        </section>

        {{-- 2. Kutipan dan cerita --}}
        <section class="{{ $wrap }} mt-14 grid gap-5 md:mt-32 md:grid-cols-2 md:gap-12" aria-label="Cerita awal">
            <blockquote class="text-[1.625rem] leading-tight font-extrabold tracking-tight md:text-[2.5rem]">&ldquo;Anda yang mengendalikan stres, bukan sebaliknya.&rdquo;</blockquote>
            <p class="text-text-secondary md:text-lg">Pertanyaannya sederhana: gimana kalau mahasiswa bisa mengenali stresnya lebih awal, tanpa biaya dan tanpa rasa canggung? Dari situ RelaxBoss dibuat.</p>
        </section>

        {{-- 3. Tentang nama --}}
        <section class="{{ $wrap }} mt-14 grid gap-6 md:mt-32 md:grid-cols-2 md:gap-12" aria-label="Arti nama RelaxBoss">
            @foreach (['Relax' => 'Ajakan untuk tenang.', 'Boss' => 'Pengingat bahwa kamu yang pegang kendali.'] as $word => $meaning)
                <div class="border-t border-border pt-6 md:pt-8">
                    <h2 class="text-5xl! leading-none font-extrabold! tracking-tight md:text-7xl!">{{ $word }}</h2>
                    <p class="mt-4 text-text-secondary md:mt-6 md:text-lg">{{ $meaning }}</p>
                </div>
            @endforeach
        </section>

        {{-- 4. Kampus dan penghargaan --}}
        @if ($collaboration !== '' || $awardText !== '')
            <section class="{{ $wrap }} mt-14 md:mt-32" aria-labelledby="judul-kampus">
                <div class="grid items-center gap-6 rounded-3xl bg-soft-lavender p-6 md:p-16 {{ $awardText !== '' ? 'md:grid-cols-[3fr_2fr] md:gap-0' : '' }}">
                    <div class="md:pr-10">
                        <h2 id="judul-kampus" class="{{ $h2 }}">Dibangun bersama kampus.</h2>
                        @if ($collaboration !== '')
                            <p class="mt-4 max-w-lg text-text-secondary md:text-lg">{{ $collaboration }}</p>
                        @endif
                    </div>
                    @if ($awardText !== '')
                        <p class="text-xl leading-snug font-bold md:border-l md:border-primary/15 md:pl-10 md:text-[1.75rem]">{{ $awardText }}</p>
                    @endif
                </div>
            </section>
        @endif

        {{-- 5. Jejak --}}
        @if (count($events) > 0)
            <section class="{{ $wrap }} mt-12 md:mt-32" aria-labelledby="judul-jejak">
                <h2 id="judul-jejak" class="{{ $h2 }}">Jejak RelaxBoss</h2>
                <ul class="mt-5 border-t border-border md:mt-10">
                    @foreach ($events as $event)
                        @php $meta = implode(' · ', array_filter([$event['date'] ?? null, $event['place'] ?? null])); @endphp
                        <li class="flex flex-col gap-4 border-b border-border py-5 md:flex-row md:gap-8 md:py-10">
                            @if (filled($event['image'] ?? null))
                                <img src="{{ asset('images/about/'.$event['image']) }}" alt="" loading="lazy" class="h-40 w-full shrink-0 rounded-2xl object-cover md:h-48 md:w-64">
                            @else
                                <span class="h-40 w-full shrink-0 rounded-2xl md:h-48 md:w-64 {{ $tones[$loop->index % 4] }}" aria-hidden="true"></span>
                            @endif
                            <div class="min-w-0">
                                @if ($meta !== '')
                                    <p class="text-sm text-text-muted">{{ $meta }}</p>
                                @endif
                                <h3 class="mt-2 text-lg! leading-snug font-bold! md:text-[1.625rem]!">{{ $event['title'] }}</h3>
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
        <section class="{{ $wrap }} mt-12 md:mt-32" aria-labelledby="judul-jaga">
            <h2 id="judul-jaga" class="{{ $h2 }}">Yang kami jaga.</h2>
            <ul class="mt-5 grid divide-y divide-border border-t border-border md:mt-10 md:grid-cols-3 md:divide-x md:divide-y-0">
                @foreach ($principles as $name => $text)
                    <li class="py-5 md:px-8 md:py-8 md:first:pl-0 md:last:pr-0">
                        <h3 class="text-lg! font-bold! md:text-[1.375rem]!">{{ $name }}</h3>
                        <p class="mt-3 text-text-secondary">{{ $text }}</p>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- 7. Tim --}}
        @if (count($teamGroups) > 0)
            <section class="{{ $wrap }} mt-10 md:mt-32" aria-labelledby="judul-tim">
                <h2 id="judul-tim" class="{{ $h2 }}">Orang-orang di baliknya.</h2>
                <div class="mt-5 divide-y divide-border border-y border-border md:mt-10">
                    @foreach ($teamGroups as $group)
                        <section class="grid gap-3 py-6 md:grid-cols-[1fr_2fr] md:gap-12 md:py-10">
                            <div>
                                <h3 class="text-lg! font-bold! md:text-[1.375rem]!">{{ $group['title'] }}</h3>
                                @if (filled($group['description'] ?? null))
                                    <p class="mt-2 text-text-secondary">{{ $group['description'] }}</p>
                                @endif
                            </div>
                            <ul class="divide-y divide-border/70">
                                @foreach ($group['members'] as $member)
                                    <li class="flex flex-col gap-1 py-4 first:pt-2 last:pb-0 md:flex-row md:items-center md:justify-between md:gap-6 md:first:pt-0">
                                        <span class="font-bold md:text-lg">{{ $member['name'] }}</span>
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
        <section class="{{ $wrap }} mt-10 md:mt-32" aria-labelledby="judul-coba">
            <div class="flex flex-col items-center gap-4 rounded-3xl bg-soft-lavender p-6 text-center md:flex-row md:gap-8 md:p-16 md:text-left">
                <img src="{{ asset('images/mood/blob-tenang.webp') }}" width="512" height="426" alt="" loading="lazy" class="h-auto w-35 shrink-0 md:w-36 lg:w-50">
                <h2 id="judul-coba" class="{{ $h2 }} md:flex-1">Mau coba pelan-pelan?</h2>
                <x-account-cta label="Buat akun gratis" class="w-full rounded-full! px-8 md:w-auto" />
            </div>
        </section>
    </div>
@endsection
