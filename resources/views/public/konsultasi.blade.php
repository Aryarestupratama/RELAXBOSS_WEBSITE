@extends('layouts.public')

@section('title', 'Konsultasi Profesional | RelaxBoss')
@section('description', 'Kapan sebaiknya mencari bantuan profesional untuk stres, dan daftar kontak bantuan yang bisa kamu hubungi.')

@php
    // Bukan urutan langkah, jadi tanpa nomor.
    $signs = [
        'Rasa tertekan sudah berminggu-minggu dan mengganggu kuliah, tidur, atau makan.',
        'Hal yang dulu kamu suka sekarang terasa hambar.',
        'Kamu terus kewalahan dan susah mengatasinya sendiri.',
        'Orang terdekat mulai khawatir.',
    ];
    $button = 'w-full rounded-full! px-8 md:w-auto';
@endphp

@section('content')
    <div class="bg-background">
        <div class="mx-auto max-w-6xl px-4 pt-8 pb-12 md:pt-14 md:pb-20">
            {{-- 1. Judul --}}
            <section class="text-center" aria-labelledby="judul-konsultasi">
                <h1 id="judul-konsultasi" data-load class="mx-auto max-w-2xl text-[2rem] leading-[1.2] font-extrabold tracking-tight text-balance md:text-[3.25rem] md:leading-[1.2] md:text-wrap">Kamu nggak harus hadapi ini sendirian.</h1>
                <p data-load class="mx-auto mt-4 max-w-xl text-base text-text-secondary md:text-lg">Ngobrol dengan profesional itu wajar. Nggak perlu nunggu sampai parah.</p>
            </section>

            {{-- 2. Kontak bantuan, hanya dari config (OQ-3). Kontak pertama = layanan darurat. --}}
            <section id="kontak-bantuan" class="mt-6 scroll-mt-24 md:mt-10" aria-label="Kontak bantuan">
                @if (count($contacts) === 0)
                    <p class="rounded-3xl bg-surface-alt px-5 py-10 text-center text-lg font-semibold">Daftar kontak sedang disiapkan.</p>
                @else
                    <ul class="grid gap-5 {{ count($contacts) > 1 ? 'md:grid-cols-2 md:gap-8' : 'mx-auto max-w-xl' }}">
                        @foreach ($contacts as $contact)
                            @php
                                $phone = $contact['phone'] ?? null;
                                $link = $contact['url'] ?? null;
                                $tel = preg_replace('/[^0-9+,]/', '', preg_replace('/\s*(?:ext\.?|ekstensi)\s*(\d+)/i', ',$1', (string) $phone));
                                $urgent = $loop->first;
                            @endphp
                            <li class="flex min-w-0 flex-col items-start rounded-3xl p-6 md:p-10 {{ $urgent ? 'bg-mood-3/50' : 'bg-soft-lavender' }}">
                                <p class="font-semibold">{{ $urgent ? 'Butuh bantuan sekarang?' : 'Mau konsultasi dengan psikolog?' }}</p>
                                <h2 class="mt-2 text-[1.375rem]! leading-snug font-bold! md:text-2xl!">{{ $contact['name'] ?? '' }}</h2>
                                @if (filled($phone))
                                    <p class="mt-3 max-w-full font-extrabold tracking-tight break-words {{ $urgent ? 'text-[2.5rem] md:text-[3.25rem]' : 'text-[1.875rem] md:text-[2.625rem]' }} leading-tight">{{ $phone }}</p>
                                @endif
                                @if ($contact['dummy'] ?? false)
                                    <p class="mt-2 text-sm">Contoh sementara, bukan kontak yang sebenarnya.</p>
                                @elseif ($urgent && filled($contact['note'] ?? null))
                                    <p class="mt-2 text-text-secondary md:text-lg">{{ $contact['note'] }}</p>
                                @endif
                                <div class="mt-auto flex w-full flex-col items-center gap-2 pt-5 md:flex-row md:gap-6 md:pt-8">
                                    @if (filled($phone))
                                        <x-button-link href="tel:{{ $tel }}" :variant="$urgent ? 'primary' : 'outline'" class="{{ $button }} {{ $urgent ? '' : 'bg-card! hover:bg-primary!' }}" aria-label="{{ $urgent ? 'Telepon' : 'Hubungi' }} {{ $contact['name'] ?? '' }}">{{ $urgent ? 'Telepon sekarang' : 'Hubungi' }}</x-button-link>
                                    @endif
                                    @if (is_string($link) && str_starts_with($link, 'https://'))
                                        <a href="{{ $link }}" rel="noopener noreferrer" class="inline-flex min-h-11 items-center font-semibold break-all text-primary underline underline-offset-4">Buka {{ preg_replace('/^www\./', '', (string) parse_url($link, PHP_URL_HOST)) }}</a>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <p class="mx-auto mt-7 max-w-md text-center font-medium md:mt-8 md:max-w-none md:text-lg">Kalau kamu atau orang di dekatmu dalam bahaya, minta seseorang menemani dan segera ke IGD terdekat.</p>
            </section>

            {{-- 3. Kapan sebaiknya mencari bantuan --}}
            <section class="mt-16 md:mt-24" aria-labelledby="kapan">
                <h2 id="kapan" class="text-[1.75rem]! leading-tight font-extrabold! tracking-tight md:text-4xl!">Kapan sebaiknya cari bantuan?</h2>
                <ul class="mt-6 border-t border-border md:mt-8">
                    @foreach ($signs as $sign)
                        <li class="border-b border-border py-5 text-lg md:py-6 md:text-[1.375rem]">{{ $sign }}</li>
                    @endforeach
                </ul>
                <div class="mt-4 flex flex-col items-start gap-2 rounded-2xl bg-mood-3/50 px-5 py-5 md:flex-row md:items-center md:justify-between md:gap-6 md:px-6">
                    <p class="text-lg font-bold md:text-[1.375rem]">Muncul pikiran untuk menyakiti diri sendiri.</p>
                    <a href="#kontak-bantuan" class="inline-flex min-h-11 shrink-0 items-center font-semibold text-primary underline underline-offset-4">Hubungi bantuan</a>
                </div>
            </section>

            <p class="mt-10 text-sm text-text-secondary md:mt-14 md:text-base">RelaxBoss bukan psikolog atau layanan medis, dan hasil asesmen bukan diagnosis.</p>
        </div>
    </div>
@endsection
