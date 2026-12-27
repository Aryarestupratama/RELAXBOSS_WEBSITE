@props(['tag' => 'h3'])
<{{ $tag }} data-slot="card-title" {{ $attributes->class(['text-base leading-snug font-bold']) }}>{{ $slot }}</{{ $tag }}>
