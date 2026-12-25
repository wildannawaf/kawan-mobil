@php
    $path = request()->path();
    $isActive = static fn (string $prefix) => $path === $prefix || str_starts_with($path, $prefix.'/');
    $navItems = [
        ['href' => route('mobil.index'), 'prefix' => 'mobil', 'label' => 'Cari Mobil', 'short' => 'Cari', 'icon' => 'search'],
        ['href' => route('bandingkan'), 'prefix' => 'bandingkan', 'label' => 'Bandingkan', 'short' => 'Bandingkan', 'icon' => 'compare'],
        ['href' => route('checklist.index'), 'prefix' => 'checklist', 'label' => 'Checklist', 'short' => 'Checklist', 'icon' => 'checklist'],
        ['href' => route('tanya'), 'prefix' => 'tanya', 'label' => 'Tanya Kawan', 'short' => 'Tanya', 'icon' => 'chat'],
    ];
    $savedActive = $isActive('tersimpan');
    $user = auth()->user();
    $dashActive = $isActive('dashboard') || $isActive('admin') || $isActive('kurator') || $isActive('inspektor');
@endphp

<header class="sticky top-0 z-40 border-b border-line bg-paper/95 backdrop-blur-[2px]">
    <div class="container-page flex h-16 items-center justify-between gap-4">
        <x-logo />

        {{-- Navbar utama desktop --}}
        <nav aria-label="Navigasi utama" class="hidden items-center gap-1 rounded-[var(--radius-float)] border border-line bg-white p-1 lg:flex">
            @foreach($navItems as $item)
                @php $active = $isActive($item['prefix']); @endphp
                <a
                    href="{{ $item['href'] }}"
                    @if($active) aria-current="page" @endif
                    class="font-ui inline-flex h-9 items-center gap-1.5 rounded-[var(--radius-control)] px-3.5 text-[14px] font-semibold transition-colors {{ $active ? 'bg-navy text-white' : 'text-charcoal hover:bg-muted-bg hover:text-navy' }}"
                >
                    @switch($item['icon'])
                        @case('search')
                            <svg aria-hidden="true" class="size-4 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                            @break
                        @case('compare')
                            <svg aria-hidden="true" class="size-4 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/><path d="M15 3v18"/></svg>
                            @break
                        @case('checklist')
                            <svg aria-hidden="true" class="size-4 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/></svg>
                            @break
                        @case('chat')
                            <svg aria-hidden="true" class="size-4 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                            @break
                    @endswitch
                    <span>{{ $item['label'] }}</span>
                    @if($item['prefix'] === 'bandingkan')
                        <span data-compare-count class="num rounded-[2px] px-1.5 py-0.5 text-[11px] leading-none {{ $active ? 'bg-white/20 text-white' : 'bg-teal-tint text-teal-ink' }}" hidden></span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2">
            <a
                href="{{ route('tersimpan') }}"
                @if($savedActive) aria-current="page" @endif
                class="font-ui inline-flex h-10 items-center gap-2 rounded-[var(--radius-control)] border px-2.5 text-[14px] font-semibold transition-colors {{ $savedActive ? 'border-navy bg-navy text-white' : 'border-transparent text-ink-2 hover:border-line hover:bg-white hover:text-navy' }}"
            >
                <svg aria-hidden="true" class="size-[18px]" data-saved-icon viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>
                <span class="hidden sm:inline">Tersimpan</span>
                <span data-saved-count class="num text-[13px] {{ $savedActive ? 'text-white' : 'text-navy' }}" hidden></span>
            </a>

            @if($user)
                <a
                    href="{{ route('dashboard') }}"
                    class="font-ui inline-flex h-10 items-center gap-2 rounded-[var(--radius-control)] border px-3 text-[13px] font-semibold transition-colors {{ $dashActive ? 'border-navy bg-navy text-white' : 'border-line bg-white text-navy hover:bg-muted-bg' }}"
                >
                    <span class="max-w-[90px] truncate">{{ $user->name }}</span>
                    <span class="hidden rounded-[2px] px-1.5 py-0.5 text-[10px] uppercase tracking-wider sm:inline {{ $dashActive ? 'bg-white/20 text-white' : $user->role->badgeClass() }}">
                        {{ $user->role->value }}
                    </span>
                </a>
            @else
                <a
                    href="{{ route('login') }}"
                    class="font-ui inline-flex h-10 items-center rounded-[var(--radius-control)] border border-navy bg-white px-3 text-[13px] font-semibold text-navy transition-colors hover:bg-navy hover:text-white"
                >
                    Masuk
                </a>
            @endif
        </div>
    </div>
</header>
