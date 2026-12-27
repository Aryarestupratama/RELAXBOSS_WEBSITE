@props(['category', 'label'])
{{-- Titik warna + nama kategori artikel. Kelas ditulis lengkap agar terbaca Tailwind. --}}
@php $dot = ['kecemasan' => 'bg-mood-1/40', 'tidur' => 'bg-mood-2/60', 'stres' => 'bg-mood-3/40', 'burnout' => 'bg-mood-4/50'][$category] ?? 'bg-mood-5/60'; @endphp
<p {{ $attributes->class('flex items-center gap-2 text-xs font-semibold text-text-secondary') }}>
    <span class="size-2.5 shrink-0 rounded-full {{ $dot }}" aria-hidden="true"></span>{{ $label }}
</p>
