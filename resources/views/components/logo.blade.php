@props(['inverted' => false])
<a href="{{ route('home') }}" class="inline-flex items-center gap-2 {{ $inverted ? 'text-white' : 'text-navy' }}" aria-label="Kawan Mobil, ke beranda">
    {{-- <span aria-hidden="true" class="grid size-5 place-items-center rounded-[2px] border-2 {{ $inverted ? 'border-white' : 'border-navy' }}">
        <svg viewBox="0 0 24 24" class="size-3.5 text-teal" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 6 9 17l-5-5" />
        </svg>
    </span> --}}
    <span class="font-ui text-[18px] font-extrabold tracking-[-0.02em]">Kawan Mobil</span>
</a>
