@props(['id', 'title', 'number' => null, 'highlight' => false])
{{-- Satu bagian dokumen hukum, dipisah garis tipis. `highlight` memberi kotak ungu muda. --}}
<section id="{{ $id }}" aria-labelledby="{{ $id }}-judul" data-reveal class="scroll-mt-24 border-b border-border py-8 md:py-12 lg:first-of-type:pt-0">
    <div class="{{ $highlight ? 'rounded-2xl bg-soft-lavender p-4 md:p-8' : '' }}">
        <div class="flex items-baseline gap-3">
            @if ($number !== null)
                <span class="text-xs tabular-nums text-text-muted" aria-hidden="true">{{ sprintf('%02d', $number) }}</span>
            @endif
            <h2 id="{{ $id }}-judul" class="text-xl! leading-snug font-extrabold! tracking-tight md:text-[1.75rem]!">{{ $title }}</h2>
        </div>
        <div class="mt-3 space-y-3 leading-relaxed md:mt-4 {{ $highlight ? 'text-text' : 'text-text-secondary' }} [&_a]:font-medium [&_a]:text-primary [&_a]:underline [&_a]:underline-offset-4 [&_a:hover]:text-nav-hover">
            {{ $slot }}
        </div>
    </div>
</section>
