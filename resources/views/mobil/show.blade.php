@extends('layouts.app')

@section('title', $name)
@section('description', $car['summary'])

@section('content')
@php
    $sections = [
        ['id' => 'ringkasan', 'num' => '01', 'label' => 'Ringkasan'],
        ['id' => 'plus-minus', 'num' => '02', 'label' => 'Plus & minus'],
        ['id' => 'penyakit', 'num' => '03', 'label' => 'Penyakit umum'],
        ['id' => 'biaya', 'num' => '04', 'label' => 'Biaya kepemilikan'],
        ['id' => 'kesimpulan', 'num' => '05', 'label' => 'Kesimpulan'],
    ];
    $firstVariant = $car['variants'][0];
    $impactStyle = [
        'ringan' => ['text' => 'text-ink-2', 'dot' => 'bg-gray'],
        'biaya' => ['text' => 'text-amber-ink', 'dot' => 'bg-amber'],
        'serius' => ['text' => 'text-red-ink', 'dot' => 'bg-red'],
    ];
    $annualKmDefault = 12000;
    $fuelPrice = 10000;
    $fuelRangeDefault = null;
    if (($firstVariant['fuelEconomy']['value'] ?? null) !== null) {
        $fuelRangeDefault = [
            'min' => (int) round(($annualKmDefault / $firstVariant['fuelEconomy']['value']['max']) * $fuelPrice),
            'max' => (int) round(($annualKmDefault / $firstVariant['fuelEconomy']['value']['min']) * $fuelPrice),
        ];
    }
    $annualTotalDefault = null;
    if (($car['ownership']['annualTax']['value'] ?? null) && ($car['ownership']['serviceCostPerYear']['value'] ?? null) && $fuelRangeDefault) {
        $annualTotalDefault = [
            'min' => $car['ownership']['annualTax']['value']['min'] + $car['ownership']['serviceCostPerYear']['value']['min'] + $fuelRangeDefault['min'],
            'max' => $car['ownership']['annualTax']['value']['max'] + $car['ownership']['serviceCostPerYear']['value']['max'] + $fuelRangeDefault['max'],
        ];
    }
@endphp

<div class="container-page pt-8 md:pt-12" id="km-insight-root">
    {{-- Baris atas --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('mobil.index') }}" class="font-ui inline-flex items-center gap-1.5 text-[14px] font-semibold text-teal-ink hover:underline hover:underline-offset-4">
            <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
            Daftar mobil
        </a>
        <div class="flex items-center gap-2 lg:hidden">
            <button type="button" data-save-toggle="{{ $car['slug'] }}" data-car-name="{{ $name }}" aria-pressed="false" class="font-ui inline-flex h-9 items-center gap-2 rounded-[var(--radius-control)] border border-gray bg-white px-3 text-[13px] font-semibold text-charcoal hover:bg-muted-bg">
                <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>
                <span>Simpan</span>
            </button>
            <button type="button" data-share-page data-share-title="{{ $name }} · Kawan Mobil" data-share-text="{{ $name }} ({{ \App\Support\Format::years($car['yearStart'], $car['yearEnd']) }}): {{ $car['summary'] }}" class="font-ui inline-flex h-9 items-center gap-1.5 rounded-[var(--radius-control)] px-2.5 text-[13px] font-semibold text-charcoal hover:bg-navy/[0.06]">
                <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/></svg>
                Bagikan
            </button>
        </div>
    </div>

    {{-- Indeks bagian horizontal mobile --}}
    <nav aria-label="Bagian analisis" class="sticky top-16 z-20 -mx-4 mt-6 overflow-x-auto border-y border-line bg-paper/95 px-4 py-2.5 sm:-mx-8 sm:px-8 lg:hidden">
        <ol class="flex items-center gap-5 whitespace-nowrap">
            @foreach($sections as $s)
                <li>
                    <a href="#{{ $s['id'] }}" data-sec-link="{{ $s['id'] }}" class="font-ui inline-flex items-baseline gap-1.5 text-[13px] font-semibold {{ $loop->first ? 'text-navy underline underline-offset-4' : 'text-ink-2' }}">
                        <span class="tabular-nums text-[12px] text-gray">{{ $s['num'] }}</span>
                        {{ $s['label'] }}
                    </a>
                </li>
            @endforeach
        </ol>
    </nav>

    {{-- Grid 3 kolom editorial --}}
    <div class="mt-8 grid gap-10 lg:mt-10 lg:grid-cols-12 lg:gap-8">
        {{-- Kolom kiri: indeks & aksi --}}
        <aside class="hidden lg:col-span-3 lg:block">
            <div class="sticky top-24 space-y-8">
                <nav aria-label="Bagian analisis">
                    <p class="label-caps mb-3 text-ink-2">Daftar bagian</p>
                    <ol class="space-y-1 border-l border-line">
                        @foreach($sections as $s)
                            <li>
                                <a href="#{{ $s['id'] }}" data-sec-link="{{ $s['id'] }}" class="font-ui -ml-px flex items-baseline gap-3 border-l-2 py-1.5 pl-3 text-[14px] font-semibold transition-colors {{ $loop->first ? 'border-navy text-navy' : 'border-transparent text-ink-2 hover:text-navy' }}">
                                    <span class="tabular-nums text-[12px] {{ $loop->first ? 'text-navy' : 'text-gray' }}">{{ $s['num'] }}</span>
                                    {{ $s['label'] }}
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </nav>

                <div class="flex max-w-[220px] flex-col gap-2">
                    <a href="{{ route('checklist.show', $car['slug']) }}" class="font-ui inline-flex h-9 items-center justify-start gap-2 rounded-[var(--radius-control)] bg-navy px-3 text-[13px] font-semibold text-white hover:bg-navy-hover">
                        <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/></svg>
                        Checklist model ini
                    </a>
                    <button type="button" data-compare-toggle="{{ $car['slug'] }}" data-car-name="{{ $name }}" aria-pressed="false" class="font-ui inline-flex h-9 items-center justify-start gap-2 rounded-[var(--radius-control)] border border-gray bg-white px-3 text-[13px] font-semibold text-charcoal hover:bg-muted-bg">
                        <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                        <span>Bandingkan</span>
                    </button>
                    <button type="button" data-save-toggle="{{ $car['slug'] }}" data-car-name="{{ $name }}" aria-pressed="false" class="font-ui inline-flex h-9 items-center justify-start gap-2 rounded-[var(--radius-control)] border border-gray bg-white px-3 text-[13px] font-semibold text-charcoal hover:bg-muted-bg">
                        <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>
                        <span>Simpan</span>
                    </button>
                    <button type="button" data-share-page data-share-title="{{ $name }} · Kawan Mobil" data-share-text="{{ $name }} ({{ \App\Support\Format::years($car['yearStart'], $car['yearEnd']) }}): {{ $car['summary'] }}" class="font-ui inline-flex h-9 items-center justify-start gap-2 rounded-[var(--radius-control)] px-2.5 text-[13px] font-semibold text-charcoal hover:bg-navy/[0.06]">
                        <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/></svg>
                        Bagikan analisis
                    </button>
                </div>
            </div>
        </aside>

        {{-- Kolom tengah --}}
        <article class="min-w-0 lg:col-span-6">
            <header>
                <div class="flex items-center gap-3">
                    <x-body-icon :body="$car['body']" />
                    <p class="label-caps text-ink-2">{{ \App\Support\Format::BODY_LABEL[$car['body']] ?? strtoupper($car['body']) }} · {{ \App\Support\Format::years($car['yearStart'], $car['yearEnd']) }}</p>
                </div>
                <h1 class="mt-2 text-display-sm md:text-display">{{ $name }}</h1>

                <div class="mt-6 flex flex-wrap items-end gap-6 border-y border-line py-4">
                    <div class="min-w-[190px]">
                        <label for="varian-select" class="label-caps mb-2 block text-ink-2">Varian</label>
                        <select id="varian-select" class="h-11 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body text-charcoal focus:border-navy focus:outline-none">
                            @foreach($car['variants'] as $v)
                                <option value="{{ $v['id'] }}">{{ $v['name'] }} ({{ \App\Support\Format::TRANSMISSION_LABEL[$v['transmission']] ?? $v['transmission'] }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <p class="label-caps mb-1 text-ink-2">Harga pasar (<span data-v-name>{{ $firstVariant['name'] }}</span>)</p>
                        <div class="flex flex-wrap items-baseline gap-2.5">
                            <span class="num text-[22px] text-navy" data-v-price>
                                {{ ($firstVariant['marketPrice']['value'] ?? null) ? \App\Support\Format::rupiahRange($firstVariant['marketPrice']['value']) : 'Belum ada data harga' }}
                            </span>
                            <x-data-tag :status="$firstVariant['marketPrice']['status']" :note="$firstVariant['marketPrice']['note'] ?? null" :source-ids="$firstVariant['marketPrice']['sourceIds'] ?? []" :sources="$car['sources']" align="start" />
                        </div>
                    </div>
                </div>

                <p class="measure mt-6 text-body-lg text-charcoal">{{ $car['summary'] }}</p>

                <div class="mt-6 flex flex-wrap gap-2 lg:hidden">
                    <a href="{{ route('checklist.show', $car['slug']) }}" class="font-ui inline-flex h-9 items-center gap-2 rounded-[var(--radius-control)] bg-navy px-3 text-[13px] font-semibold text-white hover:bg-navy-hover">
                        Checklist model ini
                    </a>
                    <button type="button" data-compare-toggle="{{ $car['slug'] }}" data-car-name="{{ $name }}" aria-pressed="false" class="font-ui inline-flex h-9 items-center gap-2 rounded-[var(--radius-control)] border border-gray bg-white px-3 text-[13px] font-semibold text-charcoal hover:bg-muted-bg">
                        <span>Bandingkan</span>
                    </button>
                </div>
            </header>

            {{-- 01 RINGKASAN --}}
            <section class="mt-12" aria-labelledby="ringkasan">
                <x-section-header id="ringkasan" number="01" label="Ringkasan" title="Spesifikasi {{ $firstVariant['name'] }}" />
                <dl class="mt-4 border-t border-line">
                    <div class="grid grid-cols-[140px_1fr] items-baseline gap-3 border-b border-line py-3">
                        <dt class="text-small text-ink-2">Mesin</dt>
                        <dd class="flex flex-wrap items-baseline justify-between gap-2">
                            <span class="num" data-v-engine>
                                {{ ($firstVariant['engineCc']['value'] ?? null) !== null ? \App\Support\Format::number($firstVariant['engineCc']['value']).' cc' : 'Belum ada data' }}, {{ $firstVariant['fuel'] }}
                            </span>
                            <x-data-tag :status="$firstVariant['engineCc']['status']" :source-ids="$firstVariant['engineCc']['sourceIds'] ?? []" :sources="$car['sources']" compact />
                        </dd>
                    </div>
                    <div class="grid grid-cols-[140px_1fr] items-baseline gap-3 border-b border-line py-3">
                        <dt class="text-small text-ink-2">Tenaga</dt>
                        <dd class="flex flex-wrap items-baseline justify-between gap-2">
                            <span class="num" data-v-power>{{ ($firstVariant['powerPs']['value'] ?? null) !== null ? \App\Support\Format::number($firstVariant['powerPs']['value']).' PS' : 'Belum ada data' }}</span>
                            <x-data-tag :status="$firstVariant['powerPs']['status']" :source-ids="$firstVariant['powerPs']['sourceIds'] ?? []" :sources="$car['sources']" compact />
                        </dd>
                    </div>
                    <div class="grid grid-cols-[140px_1fr] items-baseline gap-3 border-b border-line py-3">
                        <dt class="text-small text-ink-2">Transmisi</dt>
                        <dd class="flex flex-wrap items-baseline justify-between gap-2">
                            <span data-v-trans-label>
                                @if(str_contains(strtoupper($firstVariant['transmissionLabel']), 'CVT'))
                                    <x-term id="cvt">CVT</x-term> {{ trim(str_ireplace('CVT', '', $firstVariant['transmissionLabel'])) }}
                                @else
                                    {{ $firstVariant['transmissionLabel'] }}
                                @endif
                            </span>
                            <span class="text-small text-ink-2" data-v-trans-kind>{{ \App\Support\Format::TRANSMISSION_LABEL[$firstVariant['transmission']] ?? $firstVariant['transmission'] }}</span>
                        </dd>
                    </div>
                    <div class="grid grid-cols-[140px_1fr] items-baseline gap-3 border-b border-line py-3">
                        <dt class="text-small text-ink-2">Konsumsi BBM</dt>
                        <dd class="flex flex-wrap items-baseline justify-between gap-2">
                            <span data-v-fuel-econ>
                                @if(($firstVariant['fuelEconomy']['value'] ?? null) !== null)
                                    <span class="num">{{ \App\Support\Format::range($firstVariant['fuelEconomy']['value'], 'km/l') }}</span>
                                    <span class="text-small text-ink-2">pemakaian nyata</span>
                                @else
                                    <span class="text-ink-2">{{ $firstVariant['fuelEconomy']['note'] ?? 'Belum ada data' }}</span>
                                @endif
                            </span>
                            <x-data-tag :status="$firstVariant['fuelEconomy']['status']" :note="$firstVariant['fuelEconomy']['note'] ?? null" :source-ids="$firstVariant['fuelEconomy']['sourceIds'] ?? []" :sources="$car['sources']" compact />
                        </dd>
                    </div>
                    <div class="grid grid-cols-[140px_1fr] items-baseline gap-3 border-b border-line py-3">
                        <dt class="text-small text-ink-2">Kapasitas kursi</dt>
                        <dd class="flex flex-wrap items-baseline justify-between gap-2">
                            <span class="num">{{ ($car['seats']['value'] ?? null) !== null ? $car['seats']['value'].' kursi' : 'Belum ada data' }}</span>
                            <x-data-tag :status="$car['seats']['status']" :source-ids="$car['seats']['sourceIds'] ?? []" :sources="$car['sources']" compact />
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- 02 PLUS & MINUS --}}
            <section class="mt-14" aria-labelledby="plus-minus">
                <x-section-header
                    id="plus-minus"
                    number="02"
                    label="Plus & minus"
                    title="Kelebihan dan kekurangan"
                    lead="Setiap poin disertai alasan agar Anda bisa menimbang apakah relevan dengan pemakaian sehari-hari."
                />
                <div class="mt-6 grid gap-8 md:grid-cols-2">
                    <div>
                        <h3 class="label-caps border-b border-navy pb-2 text-teal-ink">Kelebihan</h3>
                        <ul class="divide-y divide-line">
                            @foreach($car['pros'] as $p)
                                <li class="grid grid-cols-[20px_1fr] gap-2 py-4">
                                    <span aria-hidden="true" class="font-ui font-bold text-teal-ink">+</span>
                                    <div>
                                        <p class="font-ui font-semibold text-charcoal">{{ $p['title'] }}</p>
                                        <p class="mt-1 text-small text-ink-2">{{ $p['detail'] }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div>
                        <h3 class="label-caps border-b border-navy pb-2 text-red-ink">Kekurangan</h3>
                        <ul class="divide-y divide-line">
                            @foreach($car['cons'] as $c)
                                <li class="grid grid-cols-[20px_1fr] gap-2 py-4">
                                    <span aria-hidden="true" class="font-ui font-bold text-red-ink">−</span>
                                    <div>
                                        <p class="font-ui font-semibold text-charcoal">{{ $c['title'] }}</p>
                                        <p class="mt-1 text-small text-ink-2">{{ $c['detail'] }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </section>

            {{-- 03 PENYAKIT UMUM --}}
            <section class="mt-14" aria-labelledby="penyakit">
                <x-section-header
                    id="penyakit"
                    number="03"
                    label="Penyakit umum"
                    title="Keluhan yang sering muncul pada generasi ini"
                    lead="Berlaku umum untuk model dan generasi ini. Kondisi unit yang Anda temui di lapangan bisa berbeda tergantung riwayat perawatan."
                />
                @if(count($car['problems'] ?? []) === 0)
                    <div class="mt-5 border-y border-line py-6">
                        <p class="font-ui font-semibold text-navy">Belum ada data penyakit umum yang terverifikasi</p>
                        <p class="measure mt-1 text-small text-ink-2">
                            Karena generasi ini relatif baru atau laporan pemilik belum konsisten, kami belum mencantumkan daftar penyakit umum daripada menebak. Tetap gunakan
                            <a href="{{ route('checklist.show', $car['slug']) }}" class="text-teal-ink underline underline-offset-2">checklist pemeriksaan</a> saat cek unit.
                        </p>
                    </div>
                @else
                    <ul class="mt-4 border-t border-line">
                        @foreach($car['problems'] as $idx => $prob)
                            @php
                                $st = $impactStyle[$prob['impact']] ?? $impactStyle['ringan'];
                                $impLabel = \App\Support\Format::IMPACT_LABEL[$prob['impact']] ?? $prob['impact'];
                                $impDesc = \App\Support\Format::IMPACT_DESCRIPTION[$prob['impact']] ?? '';
                            @endphp
                            <li class="border-b border-line">
                                <details @if($idx === 0) open @endif class="group">
                                    <summary class="grid w-full cursor-pointer grid-cols-[1fr_auto_auto] items-center gap-4 py-4 text-left">
                                        <div>
                                            <p class="font-ui text-[17px] font-semibold text-navy">{{ $prob['component'] }}</p>
                                            <p class="mt-0.5 text-small text-ink-2">
                                                Perkiraan perbaikan:
                                                @if(($prob['repairCost']['value'] ?? null) !== null)
                                                    <span class="num text-charcoal">{{ \App\Support\Format::rupiahRange($prob['repairCost']['value']) }}</span>
                                                @else
                                                    Belum ada data
                                                @endif
                                            </p>
                                        </div>
                                        <span class="label-caps inline-flex items-center gap-1.5 !tracking-[0.04em] {{ $st['text'] }}" title="{{ $impDesc }}">
                                            <i aria-hidden="true" class="inline-block size-2 rounded-full {{ $st['dot'] }}"></i>
                                            {{ $impLabel }}
                                        </span>
                                        <svg aria-hidden="true" class="size-[18px] text-ink-2 transition-transform duration-150 group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                                    </summary>
                                    <div class="pb-5">
                                        <dl class="grid gap-x-4 gap-y-3 text-small sm:grid-cols-[130px_1fr]">
                                            <dt class="label-caps pt-0.5 text-ink-2">Arti dampak</dt>
                                            <dd class="text-ink-2">{{ $impDesc }}</dd>

                                            <dt class="label-caps pt-0.5 text-ink-2">Gejala</dt>
                                            <dd>{{ $prob['symptoms'] }}</dd>

                                            <dt class="label-caps pt-0.5 text-ink-2">Penyebab</dt>
                                            <dd>{{ $prob['cause'] }}</dd>

                                            <dt class="label-caps pt-0.5 text-ink-2">Cara cek</dt>
                                            <dd>
                                                {{ $prob['howToCheck'] }}
                                                @if(!empty($prob['checklistItemId']))
                                                    <a href="{{ route('checklist.show', $car['slug']) }}" class="font-ui font-semibold text-teal-ink underline underline-offset-2">Tercatat di checklist model ini</a>
                                                @endif
                                            </dd>

                                            <dt class="label-caps pt-0.5 text-ink-2">Biaya perbaikan</dt>
                                            <dd class="flex flex-wrap items-baseline gap-2">
                                                @if(($prob['repairCost']['value'] ?? null) !== null)
                                                    <span class="num">{{ \App\Support\Format::rupiahRange($prob['repairCost']['value']) }}</span>
                                                @else
                                                    <span class="text-ink-2">{{ $prob['repairCost']['note'] ?? 'Belum ada data' }}</span>
                                                @endif
                                                <x-data-tag :status="$prob['repairCost']['status']" :note="$prob['repairCost']['note'] ?? null" :source-ids="$prob['repairCost']['sourceIds'] ?? []" :sources="$car['sources']" align="start" />
                                            </dd>
                                        </dl>
                                    </div>
                                </details>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- 04 BIAYA KEPEMILIKAN --}}
            <section class="mt-14" aria-labelledby="biaya">
                <x-section-header
                    id="biaya"
                    number="04"
                    label="Biaya kepemilikan"
                    title="Biaya setelah mobil dibeli"
                    lead="Banyak pembeli hanya menghitung harga beli. Bagian ini membantu memperkirakan pengeluaran rutin tahunan."
                />

                <div class="mt-5 flex flex-wrap items-end justify-between gap-4 border-y border-line bg-white p-4">
                    <div>
                        <label for="km-bulan" class="label-caps mb-2 block text-ink-2">Perkiraan jarak tempuh Anda per bulan</label>
                        <div class="flex items-center gap-2">
                            <input id="km-bulan" type="number" min="100" max="10000" step="100" value="1000" class="num h-10 w-28 rounded-[var(--radius-control)] border border-gray bg-white px-3 text-charcoal focus:border-navy focus:outline-none">
                            <span class="text-small text-ink-2">km / bulan (<span data-annual-km>12.000</span> km / tahun)</span>
                        </div>
                    </div>
                    <p class="max-w-[34ch] text-small text-ink-2">
                        Dipakai menghitung perkiraan BBM varian <strong class="font-ui text-charcoal" data-v-name>{{ $firstVariant['name'] }}</strong> (<span data-v-fuel-type>{{ $firstVariant['fuel'] }}</span>) dengan asumsi harga bahan bakar Rp10.000/liter.
                    </p>
                </div>

                <dl class="mt-4">
                    <div class="grid grid-cols-[1fr_auto] items-baseline gap-4 border-b border-line py-3.5">
                        <dt>
                            <span class="font-ui font-semibold text-charcoal">Pajak tahunan (<x-term id="pkb">PKB</x-term>)</span>
                            @if(!empty($car['ownership']['annualTax']['note']))
                                <span class="mt-0.5 block text-small text-ink-2">{{ $car['ownership']['annualTax']['note'] }}</span>
                            @endif
                        </dt>
                        <dd class="text-right">
                            @if(($car['ownership']['annualTax']['value'] ?? null) !== null)
                                <span class="num block">{{ \App\Support\Format::rupiahRange($car['ownership']['annualTax']['value']) }}</span>
                            @else
                                <span class="block text-small text-ink-2">{{ $car['ownership']['annualTax']['note'] ?? 'Belum ada data' }}</span>
                            @endif
                            <x-data-tag :status="$car['ownership']['annualTax']['status']" :note="$car['ownership']['annualTax']['note'] ?? null" :source-ids="$car['ownership']['annualTax']['sourceIds'] ?? []" :sources="$car['sources']" />
                        </dd>
                    </div>

                    <div class="grid grid-cols-[1fr_auto] items-baseline gap-4 border-b border-line py-3.5">
                        <dt>
                            <span class="font-ui font-semibold text-charcoal">Servis berkala per tahun</span>
                            @if(!empty($car['ownership']['serviceCostPerYear']['note']))
                                <span class="mt-0.5 block text-small text-ink-2">{{ $car['ownership']['serviceCostPerYear']['note'] }}</span>
                            @endif
                        </dt>
                        <dd class="text-right">
                            @if(($car['ownership']['serviceCostPerYear']['value'] ?? null) !== null)
                                <span class="num block">{{ \App\Support\Format::rupiahRange($car['ownership']['serviceCostPerYear']['value']) }}</span>
                            @else
                                <span class="block text-small text-ink-2">{{ $car['ownership']['serviceCostPerYear']['note'] ?? 'Belum ada data' }}</span>
                            @endif
                            <x-data-tag :status="$car['ownership']['serviceCostPerYear']['status']" :note="$car['ownership']['serviceCostPerYear']['note'] ?? null" :source-ids="$car['ownership']['serviceCostPerYear']['sourceIds'] ?? []" :sources="$car['sources']" />
                        </dd>
                    </div>

                    <div class="grid grid-cols-[1fr_auto] items-baseline gap-4 border-b border-line py-3.5">
                        <dt>
                            <span class="font-ui font-semibold text-charcoal">Perkiraan BBM per tahun (<span data-v-name>{{ $firstVariant['name'] }}</span>)</span>
                            <span class="mt-0.5 block text-small text-ink-2">
                                Berdasarkan konsumsi <span data-v-fuel-econ-plain>{{ ($firstVariant['fuelEconomy']['value'] ?? null) ? \App\Support\Format::range($firstVariant['fuelEconomy']['value'], 'km/l') : 'belum ada data' }}</span> dan <span data-annual-km>12.000</span> km/tahun
                            </span>
                        </dt>
                        <dd class="text-right">
                            <span class="num block" data-annual-fuel>{{ $fuelRangeDefault ? \App\Support\Format::rupiahRange($fuelRangeDefault) : 'Belum dapat dihitung' }}</span>
                        </dd>
                    </div>

                    <div class="grid grid-cols-[1fr_auto] items-baseline gap-4 border-b-2 border-navy py-4">
                        <dt>
                            <span class="font-ui font-bold text-navy">Perkiraan biaya rutin per tahun</span>
                            <span class="mt-0.5 block text-small text-ink-2">Pajak + servis berkala + BBM. Belum termasuk pergantian suku cadang aus.</span>
                        </dt>
                        <dd class="text-right">
                            <span class="num text-[18px] text-navy" data-annual-total>{{ $annualTotalDefault ? \App\Support\Format::rupiahRange($annualTotalDefault) : 'Sebagian komponen biaya belum tersedia' }}</span>
                        </dd>
                    </div>
                </dl>

                <h3 class="font-ui mt-8 text-h3 font-semibold text-navy">Harga suku cadang yang sering diganti</h3>
                <p class="mt-1 text-small text-ink-2">Tidak keluar setiap tahun, tetapi perlu disiapkan jika komponen unit bekas sudah aus.</p>
                <dl class="mt-3 border-t border-line">
                    @foreach($car['ownership']['parts'] as $part)
                        <div class="grid grid-cols-[1fr_auto] items-baseline gap-4 border-b border-line py-3">
                            <dt>
                                <span class="text-charcoal">{{ $part['label'] }}</span>
                                @if(!empty($part['hint']))
                                    <span class="mt-0.5 block text-small text-ink-2">{{ $part['hint'] }}</span>
                                @endif
                            </dt>
                            <dd class="text-right">
                                @if(($part['cost']['value'] ?? null) !== null)
                                    <span class="num block">{{ \App\Support\Format::rupiahRange($part['cost']['value']) }}</span>
                                @else
                                    <span class="block text-small text-ink-2">{{ $part['cost']['note'] ?? 'Belum ada data' }}</span>
                                @endif
                                <x-data-tag :status="$part['cost']['status']" :note="$part['cost']['note'] ?? null" :source-ids="$part['cost']['sourceIds'] ?? []" :sources="$car['sources']" compact />
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            {{-- 05 KESIMPULAN --}}
            <section class="mt-14" aria-labelledby="kesimpulan">
                <x-section-header
                    id="kesimpulan"
                    number="05"
                    label="Kesimpulan"
                    title="Apakah mobil ini cocok untuk Anda?"
                    lead="Kami tidak memberi skor angka karena kebutuhan setiap pembeli berbeda."
                />
                <div class="mt-6 space-y-6 border-l-2 border-navy pl-5">
                    <div class="grid gap-6 sm:grid-cols-2">
                        <div>
                            <h3 class="label-caps text-teal-ink">Cocok untuk</h3>
                            <ul class="mt-2 list-disc space-y-1.5 pl-4 text-body">
                                @foreach($car['verdict']['suitableFor'] as $item)<li>{{ $item }}</li>@endforeach
                            </ul>
                        </div>
                        <div>
                            <h3 class="label-caps text-red-ink">Kurang cocok untuk</h3>
                            <ul class="mt-2 list-disc space-y-1.5 pl-4 text-body">
                                @foreach($car['verdict']['notSuitableFor'] as $item)<li>{{ $item }}</li>@endforeach
                            </ul>
                        </div>
                    </div>
                    <div class="grid gap-6 border-t border-line pt-5 sm:grid-cols-2">
                        <div>
                            <h3 class="label-caps text-ink-2">Risiko utama yang harus disadari</h3>
                            <ul class="mt-2 list-disc space-y-1.5 pl-4 text-body">
                                @foreach($car['verdict']['mainRisks'] as $item)<li>{{ $item }}</li>@endforeach
                            </ul>
                        </div>
                        <div>
                            <h3 class="label-caps text-navy">Wajib diperiksa sebelum membeli</h3>
                            <ul class="mt-2 list-disc space-y-1.5 pl-4 text-body">
                                @foreach($car['verdict']['mustCheck'] as $item)<li>{{ $item }}</li>@endforeach
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="mt-8 flex flex-wrap items-center gap-3 border-t border-line pt-6">
                    <a href="{{ route('checklist.show', $car['slug']) }}" class="font-ui inline-flex h-11 items-center gap-2 rounded-[var(--radius-control)] bg-navy px-4 text-[14px] font-semibold text-white hover:bg-navy-hover">
                        Buka checklist pemeriksaan {{ $name }}
                    </a>
                    <button type="button" data-compare-toggle="{{ $car['slug'] }}" data-car-name="{{ $name }}" aria-pressed="false" class="font-ui inline-flex h-11 items-center gap-2 rounded-[var(--radius-control)] border border-gray bg-white px-4 text-[14px] font-semibold text-charcoal hover:bg-muted-bg">
                        <span>Bandingkan</span>
                    </button>
                    <a href="{{ route('tanya', ['q' => "Apa yang perlu diperhatikan sebelum membeli {$name}?"]) }}" class="font-ui text-[14px] font-semibold text-teal-ink underline underline-offset-4">
                        Tanyakan ke Kawan AI
                    </a>
                </div>

                <footer class="mt-10 border-t border-line pt-4 text-small text-ink-2">
                    <p class="label-caps mb-1.5 text-ink-2">Sumber halaman ini</p>
                    <ul class="space-y-1">
                        @foreach($car['sources'] as $s)
                            <li>{{ $s['title'] }} — {{ $s['publisher'] }} (diakses {{ \App\Support\Format::dateId($s['accessed']) }})</li>
                        @endforeach
                    </ul>
                </footer>
            </section>
        </article>

        {{-- Kolom kanan: catatan pinggir --}}
        <aside aria-label="Catatan istilah dan data" class="hidden lg:col-span-3 lg:block">
            <div class="space-y-5 pt-24">
                <p class="label-caps text-ink-2">Catatan istilah</p>
                @foreach($marginTerms as $entry)
                    <div class="border-t border-line pt-2.5 text-small text-ink-2">
                        <p class="font-ui font-semibold text-charcoal">{{ $entry['term'] }}</p>
                        <p class="mt-1">{{ $entry['definition'] }}</p>
                    </div>
                @endforeach
                <div class="border-t border-line pt-2.5 text-small text-ink-2">
                    <p class="font-ui font-semibold text-charcoal">Batasan analisis</p>
                    <p class="mt-1">Analisis ini berlaku untuk model {{ $name }} secara umum, bukan kondisi satu unit tertentu. Selalu periksa unit langsung dan bawa ke mekanik sebelum membayar.</p>
                </div>
            </div>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
    window.KAWAN_INSIGHT_DATA = {
        variants: @json($car['variants']),
        annualTax: @json($car['ownership']['annualTax']['value'] ?? null),
        serviceCost: @json($car['ownership']['serviceCostPerYear']['value'] ?? null),
        transmissionLabels: @json(\App\Support\Format::TRANSMISSION_LABEL),
    };
</script>
@endpush
