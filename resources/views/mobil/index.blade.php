@extends('layouts.app')

@section('title', 'Cari mobil')
@section('description', 'Cari dan saring model mobil bekas yang dibahas Kawan Mobil berdasarkan merek, jenis bodi, tahun, harga pasar, dan transmisi.')

@section('content')
<div class="container-page pt-10 md:pt-14">
    <p class="label-caps text-ink-2">Car Discovery</p>
    <h1 class="mt-2 text-h1-sm md:text-h1">Cari mobil untuk dianalisis</h1>
    <p class="measure mt-2 text-ink-2">Pilih model untuk membaca kelebihan, kekurangan, penyakit umum, dan perkiraan biaya kepemilikannya.</p>

    <form id="km-discovery-form" action="{{ route('mobil.index') }}" method="get" class="mt-8">
        {{-- Kata kunci --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="q" class="label-caps mb-2 block text-ink-2">Merek atau model</label>
                <span class="relative block">
                    <svg aria-hidden="true" class="pointer-events-none absolute left-3 top-1/2 size-[18px] -translate-y-1/2 text-ink-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input
                        id="q"
                        name="q"
                        type="search"
                        value="{{ $filters['q'] }}"
                        maxlength="60"
                        placeholder="Contoh: Avanza, Jazz, Brio, Innova, MPV"
                        autocomplete="off"
                        class="h-11 w-full rounded-[var(--radius-control)] border border-gray bg-white pl-10 pr-3 text-body text-charcoal placeholder:text-ink-2/70 focus:border-navy focus:outline-none"
                    >
                </span>
            </div>
            <button type="button" id="km-filter-toggle" aria-expanded="false" aria-controls="filter-panel" class="font-ui inline-flex h-11 shrink-0 cursor-pointer items-center justify-center gap-2 rounded-[var(--radius-control)] border border-gray bg-white px-4 text-[14px] font-semibold text-charcoal hover:bg-muted-bg lg:hidden">
                <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="21" x2="14" y1="4" y2="4"/><line x1="10" x2="3" y1="4" y2="4"/><line x1="21" x2="12" y1="12" y2="12"/><line x1="8" x2="3" y1="12" y2="12"/><line x1="21" x2="16" y1="20" y2="20"/><line x1="12" x2="3" y1="20" y2="20"/><line x1="14" x2="14" y1="2" y2="6"/><line x1="8" x2="8" y1="10" y2="14"/><line x1="16" x2="16" y1="18" y2="22"/></svg>
                Filter
                @if($activeCount > 0)<span class="num text-teal-ink">{{ $activeCount }}</span>@endif
            </button>
        </div>

        {{-- Filter --}}
        <div id="filter-panel" class="mt-5 hidden gap-4 border-y border-line py-5 sm:grid-cols-2 lg:grid lg:grid-cols-6">
            <div>
                <label for="f-merek" class="label-caps mb-2 block text-ink-2">Merek</label>
                <select id="f-merek" name="merek" data-auto-submit class="h-11 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body text-charcoal focus:border-navy focus:outline-none">
                    <option value="">Semua merek</option>
                    @foreach($brands as $b)
                        <option value="{{ $b }}" @selected($filters['brand'] === $b)>{{ $b }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="f-bodi" class="label-caps mb-2 block text-ink-2">Jenis bodi</label>
                <select id="f-bodi" name="bodi" data-auto-submit class="h-11 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body text-charcoal focus:border-navy focus:outline-none">
                    <option value="">Semua jenis</option>
                    @foreach($bodies as $b)
                        <option value="{{ $b }}" @selected($filters['body'] === $b)>{{ \App\Support\Format::BODY_LABEL[$b] ?? strtoupper($b) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="f-tahun" class="label-caps mb-2 block text-ink-2">Tahun</label>
                <select id="f-tahun" name="tahun" data-auto-submit class="h-11 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body text-charcoal focus:border-navy focus:outline-none">
                    <option value="">Semua tahun</option>
                    @foreach($yearOptions as $y)
                        <option value="{{ $y }}" @selected($filters['year'] === $y)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                @php $minVal = $filters['priceMin'] ? (int) round($filters['priceMin'] / \App\Support\Format::JT) : null; @endphp
                <label for="f-min" class="label-caps mb-2 block text-ink-2">Harga minimal</label>
                <select id="f-min" name="min" data-auto-submit @if($priceInvalid) aria-invalid="true" aria-describedby="err-harga" @endif class="h-11 w-full rounded-[var(--radius-control)] border {{ $priceInvalid ? 'border-red' : 'border-gray' }} bg-white px-3 text-body text-charcoal focus:border-navy focus:outline-none">
                    <option value="">Tanpa batas</option>
                    @foreach($priceSteps as $p)
                        <option value="{{ $p }}" @selected($minVal === $p)>Rp{{ $p }} juta</option>
                    @endforeach
                </select>
            </div>
            <div>
                @php $maxVal = $filters['priceMax'] ? (int) round($filters['priceMax'] / \App\Support\Format::JT) : null; @endphp
                <label for="f-maks" class="label-caps mb-2 block text-ink-2">Harga maksimal</label>
                <select id="f-maks" name="maks" data-auto-submit @if($priceInvalid) aria-invalid="true" @endif class="h-11 w-full rounded-[var(--radius-control)] border {{ $priceInvalid ? 'border-red' : 'border-gray' }} bg-white px-3 text-body text-charcoal focus:border-navy focus:outline-none">
                    <option value="">Tanpa batas</option>
                    @foreach($priceSteps as $p)
                        <option value="{{ $p }}" @selected($maxVal === $p)>Rp{{ $p }} juta</option>
                    @endforeach
                    @if($maxVal !== null && !in_array($maxVal, $priceSteps, true))
                        <option value="{{ $maxVal }}" selected>Rp{{ $maxVal }} juta</option>
                    @endif
                </select>
            </div>
            <div>
                <p class="label-caps mb-2 text-ink-2" id="lbl-transmisi">Transmisi</p>
                <input type="hidden" name="transmisi" id="f-transmisi" value="{{ $filters['transmission'] }}">
                <div role="radiogroup" aria-labelledby="lbl-transmisi" class="inline-flex h-11 w-full overflow-hidden rounded-[var(--radius-control)] border border-gray bg-white">
                    @foreach(['all' => 'Semua', 'manual' => 'Manual', 'automatic' => 'Otomatis'] as $val => $lbl)
                        <button
                            type="button"
                            role="radio"
                            aria-checked="{{ $filters['transmission'] === $val ? 'true' : 'false' }}"
                            data-trans-btn="{{ $val }}"
                            class="font-ui flex-1 cursor-pointer border-r border-line px-2 text-[12px] font-semibold last:border-r-0 {{ $filters['transmission'] === $val ? 'bg-navy text-white' : 'text-charcoal hover:bg-muted-bg' }}"
                        >{{ $lbl }}</button>
                    @endforeach
                </div>
            </div>
            @if($priceInvalid)
                <div class="sm:col-span-2 lg:col-span-6">
                    <p id="err-harga" role="alert" class="text-small font-medium text-red-ink">Harga minimal lebih besar dari harga maksimal. Filter harga minimal tidak dipakai sampai diperbaiki.</p>
                </div>
            @endif
        </div>

        {{-- Ringkasan hasil --}}
        <div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-b border-navy pb-3">
            <p aria-live="polite" class="font-ui font-semibold text-navy">
                {{ count($results) }} mobil
                @if($anyActive)<span class="font-normal text-ink-2"> cocok dengan filter Anda</span>@endif
            </p>
            <div class="flex items-center gap-3">
                @if($anyActive)
                    <a href="{{ route('mobil.index') }}" class="font-ui inline-flex h-9 items-center gap-1.5 rounded-[var(--radius-control)] px-2.5 text-[13px] font-semibold text-charcoal hover:bg-navy/[0.06]">
                        <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                        Reset filter
                    </a>
                @endif
                <label for="f-urut" class="sr-only">Urutkan</label>
                <select id="f-urut" name="urut" data-auto-submit class="h-9 w-auto rounded-[var(--radius-control)] border border-gray bg-white px-2.5 text-small text-charcoal focus:border-navy focus:outline-none">
                    <option value="relevan" @selected($filters['sort'] === 'relevan')>Urutan default</option>
                    <option value="harga-terendah" @selected($filters['sort'] === 'harga-terendah')>Harga terendah</option>
                    <option value="harga-tertinggi" @selected($filters['sort'] === 'harga-tertinggi')>Harga tertinggi</option>
                    <option value="tahun-terbaru" @selected($filters['sort'] === 'tahun-terbaru')>Tahun terbaru</option>
                </select>
            </div>
        </div>
    </form>

    @if(count($results) > 0)
        <ul>
            @foreach($results as $car)
                <x-car-row :car="$car" :transmission="$effective['transmission']" />
            @endforeach
        </ul>
    @else
        <x-empty-state title="Tidak ada mobil yang cocok dengan filter ini">
            @if($filters['q'] !== '')
                <p>Mungkin model “{{ $filters['q'] }}” belum kami bahas. Saat ini Kawan Mobil membahas {{ $totalCount }} model. Anda tetap bisa memakai checklist umum untuk memeriksa mobil apa pun.</p>
            @else
                <p>Coba longgarkan salah satu filter. Angka dalam kurung menunjukkan jumlah mobil yang akan muncul.</p>
            @endif
            <x-slot:actions>
                @foreach($suggestions as $s)
                    <a href="{{ route('mobil.index', $s['query']) }}" class="font-ui inline-flex h-9 items-center gap-1.5 rounded-[var(--radius-control)] border border-gray bg-white px-3 text-[13px] font-semibold text-charcoal hover:bg-muted-bg">
                        {{ $s['label'] }} <span class="num text-ink-2">({{ $s['count'] }})</span>
                    </a>
                @endforeach
                <a href="{{ route('mobil.index') }}" class="font-ui inline-flex h-9 items-center text-[13px] font-semibold text-teal-ink underline underline-offset-4">Reset semua filter</a>
            </x-slot:actions>
        </x-empty-state>
    @endif
</div>
@endsection
