@extends('layouts.public')

@section('title', 'Ketentuan Penggunaan | RelaxBoss')
@section('description', 'Aturan pemakaian RelaxBoss: bukan layanan medis, tanggung jawab akun, batas pemakaian wajar, dan keterbatasan RelaxMate.')

@section('content')
    {{-- Teks final untuk fitur yang berjalan (TASK-030). --}}
    @php
        $toc = [
            'layanan' => 'Bukan layanan medis',
            'relaxmate' => 'Tentang RelaxMate',
            'akun' => 'Akunmu',
            'wajar' => 'Pemakaian yang wajar',
            'ketersediaan' => 'Ketersediaan layanan',
            'privasi' => 'Privasi dan perubahan',
        ];
    @endphp

    <x-legal-page title="Ketentuan penggunaan"
                  intro="Dengan memakai RelaxBoss, kamu menyetujui ketentuan berikut."
                  :toc="$toc"
                  active="ketentuan"
                  updated="19 Oktober 2026"
                  :summary="[
                      ['title' => 'Bukan layanan medis', 'text' => 'RelaxBoss tidak memberi diagnosis; hasil Asesmen hanyalah gambaran awal.'],
                      ['title' => 'RelaxMate bisa keliru', 'text' => 'Dalam keadaan darurat, jangan mengandalkannya; hubungi bantuan.'],
                      ['title' => 'Akunmu tanggung jawabmu', 'text' => 'Jaga kata sandimu dan pakai layanan secara wajar.'],
                  ]">
        <x-legal-section :number="1" id="layanan" :title="$toc['layanan']" :highlight="true">
            <p>
                RelaxBoss adalah alat bantu mengenali dan mencatat kondisimu. RelaxBoss bukan psikolog, bukan layanan medis, dan tidak memberi diagnosis.
                Hasil Asesmen adalah gambaran awal. Untuk penilaian yang tepat, bicarakan dengan tenaga profesional.
                Kalau kamu butuh bantuan sekarang, lihat halaman <a href="{{ url('/konsultasi') }}">Konsultasi Profesional</a>.
            </p>
        </x-legal-section>

        <x-legal-section :number="2" id="relaxmate" :title="$toc['relaxmate']">
            <p>
                RelaxMate adalah teman bicara berbasis AI. Balasannya bisa keliru atau kurang tepat, dan tidak menggantikan nasihat profesional.
                Dalam keadaan darurat, jangan mengandalkan RelaxMate; hubungi bantuan atau orang yang kamu percaya.
            </p>
        </x-legal-section>

        <x-legal-section :number="3" id="akun" :title="$toc['akun']">
            <ul class="list-disc space-y-3 pl-5 marker:text-text-secondary">
                @foreach ([
                    'Isi data akun dengan benar dan jaga kerahasiaan kata sandimu.',
                    'Kamu bertanggung jawab atas aktivitas yang terjadi lewat akunmu.',
                    'Akun dapat dinonaktifkan bila dipakai untuk menyalahgunakan layanan.',
                ] as $item)
                    <li class="pl-1">{{ $item }}</li>
                @endforeach
            </ul>
        </x-legal-section>

        <x-legal-section :number="4" id="wajar" :title="$toc['wajar']">
            <ul class="list-disc space-y-3 pl-5 marker:text-text-secondary">
                @foreach ([
                    'Jangan mencoba mengganggu, membobol, atau membebani layanan secara berlebihan.',
                    'Jangan memasukkan data pribadi orang lain tanpa izin mereka.',
                    'Ada batas jumlah percobaan dan pesan untuk menjaga layanan tetap tersedia bagi semua.',
                ] as $item)
                    <li class="pl-1">{{ $item }}</li>
                @endforeach
            </ul>
        </x-legal-section>

        <x-legal-section :number="5" id="ketersediaan" :title="$toc['ketersediaan']">
            <p>
                Layanan dapat berubah, terhenti sementara, atau berhenti sewaktu-waktu. Kami berusaha menjaganya tetap berjalan, tetapi tidak menjanjikan layanan tanpa gangguan.
            </p>
        </x-legal-section>

        <x-legal-section :number="6" id="privasi" :title="$toc['privasi']">
            <p>
                Cara kami memperlakukan datamu dijelaskan di <a href="{{ url('/privasi') }}">Kebijakan privasi</a>.
                Ketentuan ini dapat diperbarui, dan versi terbaru selalu ada di halaman ini.
            </p>
        </x-legal-section>

        <x-slot:after>
            <p>RelaxBoss bukan psikolog atau layanan medis.</p>
        </x-slot:after>
    </x-legal-page>
@endsection
