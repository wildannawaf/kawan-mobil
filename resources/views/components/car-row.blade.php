@props(['car', 'transmission' => 'all'])
@php
    $catalog = app(\App\Services\CatalogService::class);
    $name = $catalog->carName($car);
    $price = $catalog->carPriceRange($car, $transmission);
    $priceStatus = $price ? $catalog->carPriceStatus($car) : 'unavailable';
    $concern = $catalog->topConcern($car);
    $transList = array_map(static fn ($t) => \App\Support\Format::TRANSMISSION_LABEL[$t] ?? $t, $catalog->carTransmissions($car));
@endphp
<li class="grid grid-cols-[56px_1fr] gap-x-4 gap-y-3 border-b border-line py-5 lg:grid-cols-[56px_minmax(190px,1.2fr)_170px_110px_minmax(200px,1.5fr)_auto] lg:items-center" data-car-row="{{ $car['slug'] }}">
    <x-body-icon :body="$car['body']" class="mt-1 lg:mt-0" />
    <div class="min-w-0">
        <a href="{{ route('mobil.show', $car['slug']) }}" class="group inline-flex items-center gap-1.5 font-ui text-[17px] font-semibold text-navy hover:underline hover:underline-offset-4">
            {{ $name }}
            <svg aria-hidden="true" class="size-4 opacity-0 transition-opacity group-hover:opacity-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
        </a>
        <p class="text-small text-ink-2">
            {{ \App\Support\Format::BODY_LABEL[$car['body']] ?? strtoupper($car['body']) }} · {{ \App\Support\Format::years($car['yearStart'], $car['yearEnd']) }}
        </p>
    </div>

    <div class="col-start-2 lg:col-start-auto">
        <p class="label-caps text-ink-2 lg:hidden">Harga pasar</p>
        @if($price)
            <p class="num">{{ \App\Support\Format::rupiahRange($price) }}</p>
        @else
            <p class="text-small text-ink-2">Belum ada data harga</p>
        @endif
        <x-data-tag
            :status="$priceStatus"
            :sources="$car['sources']"
            :source-ids="$car['variants'][0]['marketPrice']['sourceIds'] ?? []"
            align="start"
        />
    </div>

    <div class="col-start-2 text-small lg:col-start-auto">
        <p class="label-caps text-ink-2 lg:hidden">Transmisi</p>
        {{ implode(', ', $transList) }}
    </div>

    <div class="col-start-2 text-small lg:col-start-auto">
        <p class="label-caps text-ink-2">Perlu diperhatikan</p>
        <p class="measure">{{ $concern ?? 'Belum ada data penyakit umum.' }}</p>
    </div>

    <div class="col-start-2 flex flex-wrap gap-2 lg:col-start-auto lg:justify-end">
        <button
            type="button"
            data-compare-toggle="{{ $car['slug'] }}"
            data-car-name="{{ $name }}"
            aria-pressed="false"
            class="font-ui inline-flex h-9 shrink-0 cursor-pointer items-center justify-center gap-2 whitespace-nowrap rounded-[var(--radius-control)] border border-gray bg-white px-3 text-[13px] font-semibold text-charcoal transition-colors duration-150 hover:bg-muted-bg"
        >
            <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
            <span>Bandingkan</span>
        </button>
        <button
            type="button"
            data-save-toggle="{{ $car['slug'] }}"
            data-car-name="{{ $name }}"
            aria-pressed="false"
            aria-label="Simpan {{ $name }}"
            class="font-ui inline-flex h-9 shrink-0 cursor-pointer items-center justify-center gap-2 whitespace-nowrap rounded-[var(--radius-control)] border border-gray bg-white px-3 text-[13px] font-semibold text-charcoal transition-colors duration-150 hover:bg-muted-bg"
        >
            <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>
            <span>Simpan</span>
        </button>
    </div>
</li>
