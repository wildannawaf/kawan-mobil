@php
    $catalog = app(\App\Services\CatalogService::class);
    $carNamesMap = [];
    foreach ($catalog->getAllCars() as $c) {
        $carNamesMap[$c['slug']] = $catalog->carName($c);
    }
    $path = request()->path();
    $isActive = static fn (string $prefix) => $path === $prefix || str_starts_with($path, $prefix.'/');
    $navItems = [
        ['href' => route('mobil.index'), 'prefix' => 'mobil', 'label' => 'Cari Mobil', 'short' => 'Cari', 'icon' => 'search'],
        ['href' => route('bandingkan'), 'prefix' => 'bandingkan', 'label' => 'Bandingkan', 'short' => 'Bandingkan', 'icon' => 'compare'],
        ['href' => route('checklist.index'), 'prefix' => 'checklist', 'label' => 'Checklist', 'short' => 'Checklist', 'icon' => 'checklist'],
        ['href' => route('tanya'), 'prefix' => 'tanya', 'label' => 'Tanya Kawan', 'short' => 'Tanya', 'icon' => 'chat'],
    ];
    $savedActive = $isActive('tersimpan');
    $isComparePage = $isActive('bandingkan');
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#142B3B">
    <title>@hasSection('title')@yield('title') · Kawan Mobil @else Kawan Mobil — Kenali mobilnya. Pahami risikonya. Baru beli. @endif</title>
    <meta name="description" content="@yield('description', 'Kawan Mobil membantu Anda memahami kelebihan, kekurangan, penyakit umum, biaya kepemilikan, dan pemeriksaan mobil bekas sebelum membeli.')">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        window.KAWAN_CAR_NAMES = @json($carNamesMap);
        window.KAWAN_ROUTES = {
            bandingkan: @json(route('bandingkan')),
            apiTanya: @json(route('api.tanya.ask')),
            apiTanyaStatus: @json(route('api.tanya.status')),
            checklistBase: @json(url('/checklist')),
        };
        window.KAWAN_IS_COMPARE_PAGE = @json($isComparePage);
    </script>
</head>
<body class="min-h-dvh bg-paper text-charcoal">
    <a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-navy focus:px-4 focus:py-2 focus:text-white">
        Langsung ke isi utama
    </a>

    {{-- Header / Navbar --}}
    <x-navbar />

    <main id="isi">@yield('content')</main>

    {{-- Footer --}}
    <footer class="mt-24 border-t border-line pb-28 pt-10 lg:pb-12">
        <div class="container-page grid gap-8 md:grid-cols-12">
            <div class="md:col-span-5">
                <x-logo />
                <p class="measure mt-3 text-small text-ink-2">
                    Kenali mobilnya. Pahami risikonya. Baru beli. Kawan Mobil bukan tempat jual beli dan tidak menilai kondisi unit tertentu.
                    Untuk keputusan akhir, periksakan mobil ke mekanik atau jasa inspeksi independen.
                </p>
            </div>
            <nav aria-label="Tautan footer" class="grid grid-cols-2 gap-x-6 gap-y-2 text-small md:col-span-4">
                <a href="{{ route('mobil.index') }}" class="text-charcoal hover:text-teal-ink">Cari Mobil</a>
                <a href="{{ route('bandingkan') }}" class="text-charcoal hover:text-teal-ink">Bandingkan</a>
                <a href="{{ route('checklist.index') }}" class="text-charcoal hover:text-teal-ink">Checklist</a>
                <a href="{{ route('tanya') }}" class="text-charcoal hover:text-teal-ink">Tanya Kawan</a>
                <a href="{{ route('tersimpan') }}" class="text-charcoal hover:text-teal-ink">Tersimpan</a>
                <a href="{{ route('metodologi') }}" class="text-charcoal hover:text-teal-ink">Metodologi data</a>
            </nav>
            <p class="text-small text-ink-2 md:col-span-3">
                Final Project Perancangan Interaksi
                <br>
                S1 Sistem Informasi, Telkom University Surabaya
            </p>
        </div>
    </footer>

    {{-- Mobile Bottom Navigation --}}
    <nav aria-label="Navigasi utama" class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white pb-[env(safe-area-inset-bottom)] lg:hidden">
        <ul class="grid h-16 grid-cols-4">
            @foreach($navItems as $item)
                @php $active = $isActive($item['prefix']); @endphp
                <li>
                    <a
                        href="{{ $item['href'] }}"
                        @if($active) aria-current="page" @endif
                        class="font-ui relative flex h-full flex-col items-center justify-center gap-1 text-[12px] font-semibold {{ $active ? 'text-navy before:absolute before:inset-x-5 before:top-0 before:h-0.5 before:bg-navy' : 'text-ink-2' }}"
                    >
                        <span class="relative">
                            @switch($item['icon'])
                                @case('search')
                                    <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $active ? 2 : 1.75 }}" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                                    @break
                                @case('compare')
                                    <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $active ? 2 : 1.75 }}" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/><path d="M15 3v18"/></svg>
                                    @break
                                @case('checklist')
                                    <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $active ? 2 : 1.75 }}" stroke-linecap="round" stroke-linejoin="round"><rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/></svg>
                                    @break
                                @case('chat')
                                    <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $active ? 2 : 1.75 }}" stroke-linecap="round" stroke-linejoin="round"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                                    @break
                            @endswitch
                            @if($item['prefix'] === 'bandingkan')
                                <span data-compare-count class="num absolute -right-3 -top-1.5 text-[11px] text-teal-ink" hidden></span>
                            @endif
                        </span>
                        {{ $item['short'] }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    {{-- Compare Tray --}}
    <aside
        id="km-compare-tray"
        aria-label="Perbandingan"
        hidden
        class="animate-enter fixed inset-x-0 bottom-[calc(64px+env(safe-area-inset-bottom))] z-30 border-t border-line bg-white shadow-[0_-4px_16px_rgba(20,43,59,0.08)] lg:bottom-4 lg:mx-auto lg:max-w-[1136px] lg:rounded-[var(--radius-float)] lg:border lg:shadow-[var(--shadow-float)]"
    ></aside>

    {{-- Toast Container --}}
    <div id="km-toast-root" aria-live="polite" aria-atomic="true" class="pointer-events-none fixed inset-x-4 bottom-[calc(76px+env(safe-area-inset-bottom))] z-50 flex flex-col items-center gap-2 lg:bottom-6 lg:inset-x-auto lg:right-6 lg:items-end"></div>

    @stack('scripts')
</body>
</html>
