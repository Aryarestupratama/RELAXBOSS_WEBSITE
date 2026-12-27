<x-ui.alert data-no-motion variant="crisis" icon="heart" {{ $attributes }}>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-h3 font-semibold">Butuh bantuan sekarang?</h2>
            <p>Kamu tidak harus menghadapi ini sendirian.</p>
        </div>
        <a href="{{ url('/konsultasi') }}" class="inline-flex min-h-11 items-center font-medium underline underline-offset-2">Lihat halaman Konsultasi Profesional</a>
    </div>
</x-ui.alert>
