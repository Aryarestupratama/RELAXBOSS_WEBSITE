@extends('layouts.public')

@section('title', 'RelaxBoss: Asesmen, Mood Tracker, dan RelaxMate')
@section('description', 'Kenali kondisimu lewat asesmen, pantau mood harian, dan bercerita kapan saja dengan RelaxMate. Gratis, langsung dari browser.')

@php
    // Pilihan mood di hero: hanya menyorot, tidak disimpan. Kelas ditulis lengkap agar terbaca Tailwind.
    $moods = [
        1 => ['label' => 'Berat banget', 'checked' => 'has-checked:bg-mood-1/25'],
        2 => ['label' => 'Lagi sedih', 'checked' => 'has-checked:bg-mood-2/30'],
        3 => ['label' => 'Biasa aja', 'checked' => 'has-checked:bg-mood-3/25'],
        4 => ['label' => 'Cukup baik', 'checked' => 'has-checked:bg-mood-4/30'],
        5 => ['label' => 'Senang', 'checked' => 'has-checked:bg-mood-5/30'],
    ];

    // "Lagi ngerasain yang mana?": radio + :has(), tanpa JS. `show` membuka panel milik radio yang terpilih.
    $feelings = [
        ['id' => 'cemas', 'name' => 'Cemas terus', 'text' => 'Pikiran muter terus, padahal yang ditakutkan belum tentu terjadi.', 'image' => 'emosi-kecemasan.webp', 'width' => 720, 'height' => 647, 'show' => 'group-has-[#rasa-cemas:checked]/rasa:block', 'alt' => 'Mahasiswa yang cemas memeluk lutut, dengan coretan pikiran di atas kepalanya.'],
        ['id' => 'sedih', 'name' => 'Sedih berkepanjangan', 'text' => 'Rasanya berat berhari-hari, dan hal yang dulu seru jadi hambar.', 'image' => 'emosi-depresi.webp', 'width' => 720, 'height' => 557, 'show' => 'group-has-[#rasa-sedih:checked]/rasa:block', 'alt' => 'Mahasiswa yang murung duduk di tepi tempat tidur, dengan awan kecil di atas kepalanya.'],
        ['id' => 'tidur', 'name' => 'Susah tidur', 'text' => 'Badan capek, tapi kepala belum mau berhenti.', 'image' => 'emosi-insomnia.webp', 'width' => 720, 'height' => 476, 'show' => 'group-has-[#rasa-tidur:checked]/rasa:block', 'alt' => 'Mahasiswa yang terjaga di tempat tidur pada malam hari.'],
        ['id' => 'kuliah', 'name' => 'Kewalahan sama kuliah', 'text' => 'Tugas dan tenggat datang barengan, bingung mulai dari mana.', 'image' => 'emosi-stres-akademik.webp', 'width' => 720, 'height' => 554, 'show' => 'group-has-[#rasa-kuliah:checked]/rasa:block', 'alt' => 'Mahasiswa yang kewalahan di meja belajar dengan tumpukan buku dan kertas.'],
    ];

    // Grafik contoh statis.
    $week = [
        'Sen' => 'h-10 bg-mood-2/50',
        'Sel' => 'h-14 bg-mood-1/40',
        'Rab' => 'h-12 bg-mood-3/45',
        'Kam' => 'h-20 bg-mood-4/55',
        'Jum' => 'h-16 bg-mood-4/55',
        'Sab' => 'h-24 bg-mood-2/55',
        'Min' => 'h-14 bg-mood-3/45 border border-text/60',
    ];

    // Warna titik kategori di daftar artikel.
    $dots = ['kecemasan' => 'bg-mood-1', 'tidur' => 'bg-mood-2', 'stres' => 'bg-mood-3', 'burnout' => 'bg-mood-4'];

    $video = (string) config('relaxboss.landing_video');

    $h2 = 'text-h2 leading-tight font-bold tracking-tight';
    $wrap = 'mx-auto max-w-6xl px-4 py-12 md:py-20';
    $more = 'inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-primary hover:text-nav-hover';
    $panel = 'rounded-2xl border border-border shadow-lift';
@endphp

@section('content')
    {{-- 1. Hero dan coba pilih mood --}}
    <section class="bg-background" aria-labelledby="judul-hero">
        <div class="mx-auto max-w-6xl px-4 pt-8 pb-8 text-center md:pt-12 md:pb-12">
            <h1 id="judul-hero" data-load class="mx-auto max-w-3xl text-hero leading-[1.15] font-extrabold tracking-tight text-balance md:leading-[1.15]">
                Anda yang mengendalikan stres, bukan sebaliknya.
            </h1>
            <p data-load class="mx-auto mt-4 max-w-md text-base text-text-secondary">
                Catat perasaanmu, cerita ke RelaxMate, atau kenali kondisimu lewat asesmen singkat. Mulai dari mana saja.
            </p>
            <div data-load class="mt-6 flex flex-wrap items-center justify-center gap-x-6 gap-y-2">
                <x-account-cta label="Mulai, gratis" class="rounded-full! px-6 text-sm" />
                <a href="#cara-kerja" class="{{ $more }}">Lihat cara kerjanya</a>
            </div>

            <fieldset class="group/mood mt-10 min-w-0 {{ $panel }} bg-card p-3 text-left sm:p-6">
                <legend class="sr-only">Hari ini rasanya gimana?</legend>
                <p class="border-b border-border pb-3 text-base font-bold" aria-hidden="true">Hari ini rasanya gimana?</p>
                <div class="mt-3 grid grid-cols-5 gap-1 sm:gap-3">
                    @foreach ($moods as $value => $mood)
                        <label class="flex cursor-pointer flex-col items-center gap-2 rounded-xl border border-border px-0.5 py-3 text-center transition-colors hover:bg-surface-alt has-checked:border-primary has-checked:ring-1 has-checked:ring-primary has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary {{ $mood['checked'] }}">
                            <input type="radio" name="mood-coba" value="{{ $value }}" autocomplete="off" class="sr-only">
                            <img src="{{ asset('images/mood/mood-'.$value.'.webp') }}" width="360" height="360" alt="" class="size-10 sm:size-14">
                            <span class="text-xs leading-tight font-semibold sm:text-xs">{{ $mood['label'] }}</span>
                        </label>
                    @endforeach
                </div>
                <div class="mt-4 hidden justify-center group-has-checked/mood:flex">
                    <x-account-cta label="Simpan perasaanmu, daftar gratis" class="max-w-full rounded-full! text-center text-sm whitespace-normal!" />
                </div>
            </fieldset>
        </div>
    </section>

    {{-- 2. Lagi ngerasain yang mana --}}
    <section class="border-y border-border bg-surface-alt" aria-labelledby="judul-rasa">
        <div class="{{ $wrap }}">
            <h2 id="judul-rasa" class="{{ $h2 }}">Lagi ngerasain yang mana?</h2>
            <div class="group/rasa mt-8 grid items-center gap-6 md:grid-cols-[2fr_3fr] md:gap-8">
                <div role="radiogroup" aria-labelledby="judul-rasa" class="flex flex-col gap-1">
                    @foreach ($feelings as $feeling)
                        <label class="flex min-h-12 cursor-pointer items-center rounded-xl border-[1.5px] border-transparent px-3 text-base font-semibold text-text-secondary transition-colors hover:text-primary has-checked:border-primary has-checked:bg-card has-checked:text-primary has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary">
                            <input id="rasa-{{ $feeling['id'] }}" type="radio" name="rasa" autocomplete="off" class="sr-only" @checked($loop->first)>
                            {{ $feeling['name'] }}
                        </label>
                    @endforeach
                </div>
                <div class="{{ $panel }} min-w-0 bg-card p-4 md:p-5" aria-live="polite">
                    @foreach ($feelings as $feeling)
                        <div class="hidden {{ $feeling['show'] }}">
                            <div class="grid h-48 place-items-center rounded-xl bg-soft-lavender/50 p-3 sm:h-60">
                                <img src="{{ asset('images/landing/'.$feeling['image']) }}" width="{{ $feeling['width'] }}" height="{{ $feeling['height'] }}" alt="{{ $feeling['alt'] }}" loading="lazy" class="size-full min-h-0 object-contain">
                            </div>
                            <p class="mt-4 text-base sm:min-h-12">{{ $feeling['text'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- 3. Cara kerja: contoh statis pola mood dan chat --}}
    <section id="cara-kerja" class="scroll-mt-20 bg-background" aria-label="Cara kerja RelaxBoss">
        <div class="{{ $wrap }} grid gap-4 lg:grid-cols-[10fr_7fr]">
            <div class="{{ $panel }} flex min-w-0 flex-col p-5">
                <h2 class="{{ $h2 }}">Lihat pola perasaanmu</h2>
                <p class="mt-3 max-w-sm text-text-secondary">Satu ketukan sehari. Setelah seminggu, kamu mulai tahu hari mana yang paling berat.</p>
                <div class="mt-auto pt-8">
                    <div role="img" aria-label="Contoh grafik mood Senin sampai Minggu" class="grid grid-cols-7 items-end gap-1 rounded-xl border border-border bg-surface-alt/60 p-3 sm:gap-2">
                        @foreach ($week as $day => $bar)
                            <div class="flex flex-col items-center gap-1.5" aria-hidden="true">
                                <span class="w-full rounded-xl {{ $bar }}"></span>
                                <span class="text-xs {{ $loop->last ? 'font-bold text-text' : 'text-text-muted' }}">{{ $day }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="{{ $panel }} flex min-w-0 flex-col bg-soft-lavender/40 p-5">
                <h2 class="{{ $h2 }}">Cerita tanpa harus rapi</h2>
                <p class="mt-3 text-text-secondary">RelaxMate, teman bicara berbasis AI, siap membaca kapan saja. Bukan psikolog.</p>
                <div class="mt-auto pt-6">
                    <div class="flex flex-col gap-2 rounded-xl bg-card p-3 text-sm leading-snug">
                        <p class="ml-8 self-end rounded-xl rounded-br-sm bg-primary px-3 py-2 text-on-primary">Aku lagi kewalahan sama jadwal kuliah minggu ini.</p>
                        <div class="flex items-end gap-2">
                            <img src="{{ asset('images/relaxmate/relaxmate-avatar.webp') }}" width="192" height="192" alt="RelaxMate" loading="lazy" class="size-7 shrink-0">
                            <p class="rounded-xl rounded-bl-sm bg-surface-alt px-3 py-2">Pelan-pelan ya. Mau kita pilih satu hal paling ringan dulu?</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. Asesmen (data dari database) --}}
    <section class="border-y border-border bg-surface-alt" aria-labelledby="judul-asesmen">
        <div class="{{ $wrap }}">
            <h2 id="judul-asesmen" class="{{ $h2 }}">Kenali dulu, baru cari jalannya.</h2>
            <p class="mt-2 text-text-secondary">
                Hasilnya gambaran awal, bukan diagnosis.@if (filled(config('relaxboss.assessment_validation'))) Divalidasi psikolog berlisensi.@endif
            </p>
            @if ($assessments->isNotEmpty())
                <ul class="mt-6 flex flex-col gap-2">
                    @foreach ($assessments as $item)
                        <li>
                            <a href="{{ url('/asesmen/'.$item['slug']) }}" class="group flex min-h-14 items-center gap-3 rounded-xl border border-border bg-card px-4 py-3 text-text shadow-card transition-shadow hover:shadow-lift-hover">
                                <span class="flex min-w-0 flex-1 flex-col gap-x-3 sm:flex-row sm:items-baseline">
                                    <span class="font-bold">{{ $item['name'] }}</span>
                                    <span class="text-sm text-text-secondary">{{ $item['question_count'] }} pertanyaan · sekitar {{ $item['estimated_minutes'] }} menit</span>
                                </span>
                                <x-icon name="arrow-right" class="size-4 shrink-0 transition-transform group-hover:translate-x-1" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-6 text-text-secondary">Daftar asesmen sedang disiapkan.</p>
            @endif
            <a href="{{ url('/asesmen') }}" class="mt-3 {{ $more }}">Lihat semua asesmen <x-icon name="arrow-right" class="size-4" /></a>
        </div>
    </section>

    {{-- Video: tersembunyi sampai config('relaxboss.landing_video') terisi --}}
    @if ($video !== '')
        <section class="bg-background" aria-label="Video pengenalan RelaxBoss">
            <div class="{{ $wrap }}">
                <div class="relative overflow-hidden {{ $panel }} bg-surface-alt" data-video>
                    <video src="{{ asset($video) }}" poster="{{ asset((string) config('relaxboss.landing_video_poster')) }}" controls preload="none" playsinline class="block aspect-video w-full object-contain"></video>
                    <button type="button" class="absolute inset-0 m-auto grid size-14 cursor-pointer place-items-center rounded-full bg-primary text-on-primary shadow-lift md:size-16" aria-label="Putar video pengenalan RelaxBoss" data-video-play hidden>
                        <x-icon name="play" class="size-6 fill-current" />
                    </button>
                </div>
                <p class="mt-3 text-text-secondary">Lihat RelaxBoss dalam satu menit.</p>
            </div>
        </section>
    @endif

    {{-- 5. Artikel terbaru (data dari database). Latar menyesuaikan agar tidak menempel dengan bagian asesmen. --}}
    @if ($articles->isNotEmpty())
        @php $featured = $articles->first(); @endphp
        <section class="{{ $video !== '' ? 'border-y border-border bg-surface-alt' : 'bg-background' }}" aria-labelledby="judul-bacaan">
            <div class="{{ $wrap }}">
                <div class="grid gap-x-4 md:grid-cols-[1fr_auto] md:items-end">
                    <h2 id="judul-bacaan" class="{{ $h2 }}">Bacaan buat hari yang berat.</h2>
                    <div class="mt-6 grid gap-x-6 md:col-span-2 md:row-start-2 {{ $articles->count() > 1 ? 'md:grid-cols-[10fr_7fr]' : '' }}">
                        <a href="{{ url('/artikel/'.$featured['slug']) }}" class="flex min-h-48 min-w-0 flex-col rounded-2xl bg-mood-3/30 p-5 text-text transition-shadow hover:shadow-lift-hover md:p-8">
                            <span class="text-xs font-semibold text-text-secondary">{{ $featured['category_label'] }}</span>
                            <h3 class="mt-3 text-h3 font-bold! md:text-h2 md:leading-tight">{{ $featured['title'] }}</h3>
                            <span class="mt-auto inline-flex items-center gap-2 pt-6 text-sm font-semibold">Baca <x-icon name="arrow-right" class="size-4" /></span>
                        </a>
                        @if ($articles->count() > 1)
                            <ul class="flex min-w-0 flex-col divide-y divide-border border-b border-border md:border-t">
                                @foreach ($articles->skip(1) as $item)
                                    <li class="flex flex-1">
                                        <a href="{{ url('/artikel/'.$item['slug']) }}" class="group flex w-full flex-col justify-center py-4 text-text">
                                            <span class="flex items-center gap-2 text-xs font-semibold text-text-secondary">
                                                <span class="size-2 rounded-full {{ $dots[$item['category']] ?? 'bg-mood-5' }}" aria-hidden="true"></span>{{ $item['category_label'] }}
                                            </span>
                                            <h3 class="mt-2 font-bold! group-hover:text-nav-hover">{{ $item['title'] }}</h3>
                                            <span class="mt-3 inline-flex items-center gap-2 text-sm font-semibold">Baca <x-icon name="arrow-right" class="size-4" /></span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                    <a href="{{ url('/artikel') }}" class="mt-3 justify-self-start md:col-start-2 md:row-start-1 md:mt-0 {{ $more }}">Lihat semua artikel <x-icon name="arrow-right" class="size-4" /></a>
                </div>
            </div>
        </section>
    @endif

    {{-- 6. Cerita asal --}}
    <section class="border-t border-border bg-background" aria-labelledby="judul-cerita">
        <div class="{{ $wrap }}">
            <h2 id="judul-cerita" class="{{ $h2 }}">Berawal dari burnout saat kuliah.</h2>
            <p class="mt-3 max-w-2xl text-text-secondary">RelaxBoss dibuat mahasiswa Universitas Mercu Buana, bersama dosen dan psikolog, supaya kamu punya tempat untuk berhenti sebentar sebelum semuanya menumpuk.</p>
            <a href="{{ url('/tentang') }}" class="mt-2 {{ $more }}">Kenalan dengan kami <x-icon name="arrow-right" class="size-4" /></a>
        </div>
    </section>

    {{-- 7. Ajakan akhir --}}
    <section class="bg-background" aria-labelledby="judul-penutup">
        <div class="mx-auto max-w-6xl px-4 pt-4 pb-8 md:pb-16">
            <div class="flex flex-col gap-6 rounded-2xl border border-border sm:flex-row sm:items-center sm:justify-between bg-soft-lavender/60 p-6 md:p-8">
                <div>
                    <h2 id="judul-penutup" class="{{ $h2 }}">Nggak harus beres hari ini.</h2>
                    <p class="mt-2 text-text-secondary">Cukup mulai dari satu hal kecil.</p>
                    <x-account-cta label="Buat akun gratis" class="mt-4 rounded-full! px-5 text-sm" />
                </div>
                <img src="{{ asset('images/mood/blob-tenang.webp') }}" width="512" height="426" alt="" loading="lazy" class="h-auto w-30 shrink-0 self-center md:mr-6 md:w-42.5">
            </div>
        </div>
    </section>
@endsection
