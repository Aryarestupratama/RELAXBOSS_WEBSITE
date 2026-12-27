@extends('layouts.public')

@section('title', 'Daftar Asesmen | RelaxBoss')
@section('description', 'Pilih asesmen untuk mengenali kondisimu: stres, kecemasan, dan kelelahan. Gratis, hasilnya bisa kamu lihat lagi kapan saja.')

@php
    $headlines = (array) config('relaxboss.assessment_headlines', []);
    // Warna kartu bergiliran.
    $tones = ['bg-mood-2/30', 'bg-soft-lavender/60', 'bg-mood-4/30', 'bg-mood-3/25'];
@endphp

@section('content')
    <div class="bg-background">
        <div class="mx-auto max-w-6xl px-4 pb-14 md:pb-20">
            {{-- 1. Judul dan maskot (maskot disembunyikan di HP) --}}
            <section class="flex items-center justify-between gap-8 py-10 md:py-20" aria-labelledby="judul-asesmen">
                <div class="min-w-0">
                    <h1 id="judul-asesmen" data-load class="max-w-xl text-[2rem] leading-[1.2] font-extrabold tracking-tight text-balance md:text-[3.5rem] md:leading-[1.2]">
                        Kenali dulu, baru cari jalannya.
                    </h1>
                    <p data-load class="mt-5 max-w-lg text-base text-text-secondary md:text-lg">
                        Jawab beberapa pertanyaan singkat tentang dua minggu terakhirmu. Hasilnya gambaran awal, bukan diagnosis.
                    </p>
                </div>
                <img src="{{ asset('images/mood/mood-1.webp') }}" width="360" height="360" alt="" class="mr-4 hidden size-40 shrink-0 md:block">
            </section>

            {{-- 2. Daftar asesmen (data dari database) --}}
            <section aria-labelledby="judul-daftar-asesmen">
                <h2 id="judul-daftar-asesmen" class="text-2xl leading-tight font-bold tracking-tight md:text-[2.5rem]">Mana yang lagi kamu rasakan?</h2>

                @if ($assessments->isEmpty())
                    <div class="mx-auto mt-8 max-w-xl rounded-3xl bg-card px-5 py-8 shadow-lift">
                        <x-empty-state icon="clipboard-list" title="Daftar asesmen sedang disiapkan.">
                            <x-button-link href="{{ url('/') }}" class="rounded-full! px-6 text-sm">Kembali ke Beranda</x-button-link>
                        </x-empty-state>
                    </div>
                @else
                    <ul class="mt-6 flex flex-col gap-4 md:mt-10 md:gap-6">
                        @foreach ($assessments as $item)
                            @php
                                // Judul perasaan dicocokkan dari kode instrumen di nama; tanpa padanan, nama jadi judul.
                                $headline = collect($headlines)->first(fn (string $text, string $code): bool => str_contains(mb_strtoupper($item['name']), $code));
                            @endphp
                            <li class="flex flex-col items-start gap-4 rounded-3xl border border-border/70 p-5 sm:flex-row sm:items-center sm:justify-between sm:gap-6 md:p-10 {{ $tones[$loop->index % count($tones)] }}">
                                <div class="min-w-0">
                                    @if ($headline)
                                        <p class="text-sm font-semibold text-text-secondary">{{ $item['name'] }}</p>
                                    @endif
                                    <h3 class="mt-1 text-xl leading-snug font-bold! md:text-[2rem]">{{ $headline ?? $item['name'] }}</h3>
                                    <p class="mt-2 text-text-secondary md:text-lg">{{ $item['question_count'] }} pertanyaan · sekitar {{ $item['estimated_minutes'] }} menit</p>
                                    @if ($item['is_demo'])
                                        <p class="mt-1 text-sm text-text-secondary">Instrumen contoh untuk pengembangan, bukan asesmen yang sebenarnya.</p>
                                    @endif
                                </div>
                                <x-button-link href="{{ url('/asesmen/'.$item['slug']) }}" class="w-full rounded-full! px-7 sm:w-auto" aria-label="Lihat asesmen {{ $item['name'] }}">Lihat asesmen</x-button-link>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- 3. Validasi (hanya bila config terisi, RULE-049) --}}
            @if (count($validation) > 0)
                <ul class="mt-14 flex flex-col divide-y divide-border border-y border-border py-2 md:mt-24 md:flex-row md:divide-x md:divide-y-0 md:py-8" aria-label="Validasi asesmen">
                    @foreach ($validation as $item)
                        <li class="py-3 text-base font-medium md:px-8 md:py-0 md:text-lg md:first:pl-0">{{ $item['title'] }}</li>
                    @endforeach
                </ul>
            @endif

            {{-- 4. Catatan --}}
            <p class="mt-8 text-sm text-text-secondary md:mt-10">
                @guest Kamu perlu masuk untuk mengerjakan, supaya hasilnya tersimpan di riwayatmu. @endguest
                Untuk penilaian yang tepat, <a href="{{ url('/konsultasi') }}" class="underline underline-offset-4 hover:text-primary">bicarakan dengan profesional</a>.
            </p>
        </div>
    </div>
@endsection
