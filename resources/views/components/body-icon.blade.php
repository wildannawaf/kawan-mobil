@props(['body' => 'mpv', 'class' => ''])
@php
    $paths = [
        'hatchback' => 'M3 21h4m10 0h22m10 0h4v-6l-8-2-8-8H18l-8 8-7 2v6M19 13h22',
        'mpv' => 'M3 21h4m10 0h22m10 0h4v-7l-6-2-5-8H12L7 12l-4 2v7M9 12h40',
        'suv' => 'M3 21h4m10 0h22m10 0h4v-8l-7-1-6-7H13l-6 7-4 1v8M8 12h41',
        'sedan' => 'M3 21h4m10 0h22m10 0h4v-5l-6-2-9-7H21l-8 6-10 2v6M14 13h31',
    ];
    $labels = \App\Support\Format::BODY_LABEL;
@endphp
<svg
    viewBox="0 0 56 28"
    fill="none"
    stroke="currentColor"
    stroke-width="1.5"
    stroke-linecap="round"
    stroke-linejoin="round"
    role="img"
    aria-label="{{ $labels[$body] ?? strtoupper($body) }}"
    class="h-7 w-14 text-navy {{ $class }}"
>
    <path d="{{ $paths[$body] ?? $paths['mpv'] }}" />
    <circle cx="12" cy="21" r="4" />
    <circle cx="44" cy="21" r="4" />
</svg>
