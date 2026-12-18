@extends('layouts.app')

@section('content')
@php $catalog = app(\App\Services\CatalogService::class); @endphp

{{-- Pembuka --}}
<section class="container-page grid gap-12 pb-16 pt-12 md:pt-16 lg:grid-cols-12 lg:gap-8 lg:pb-20 lg:pt-20">
    <div class="lg:col-span-7">
        <p class="label-caps text-ink-2">Pendamping keputusan membeli mobil bekas</p>
        <h1 class="mt-4 max-w-[16ch] text-display-sm md:text-display">Kenali mobilnya. Pahami risikonya. Baru beli.</h1>
        <p class="measure mt-5 text-body-lg text-charcoal">
            Kawan Mobil menjelaskan kelebihan, kekurangan, dan penyakit umum sebuah mobil dalam bahasa sehari-hari, supaya Anda tahu apa
            yang perlu diperiksa sebelum membayar.
        </p>

        <form action="{{ route('mobil.index') }}" method="get" role="search" class="mt-8 grid max-w-[640px] gap-3 sm:grid-cols-[1fr_180px_auto] sm:items-end">
            <div>
                <label for="home-q" class="label-caps mb-2 block text-ink-2">Merek atau model</label>
                <span class="relative block">
                    <svg aria-hidden="true" class="pointer-events-none absolute left-3 top-1/2 size-[18px] -translate-y-1/2 text-ink-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input id="home-q" name="q" placeholder="Contoh: Avanza, Jazz, Brio, Ertiga" maxlength="60" autocomplete="off" class="h-11 w-full rounded-[var(--radius-control)] border border-gray bg-white pl-10 pr-3 text-body text-charcoal placeholder:text-ink-2/70 focus:border-navy focus:outline-none">
                </span>
            </div>
            <div>
                <label for="home-budget" class="label-caps mb-2 block text-ink-2">Budget maksimal</label>
                <select id="home-budget" name="maks" class="h-11 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body text-charcoal focus:border-navy focus:outline-none">
                    <option value="">Semua budget</option>
                    @foreach($budgets as $b)
                        <option value="{{ $b }}">Rp{{ $b }} juta</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="font-ui inline-flex h-11 shrink-0 cursor-pointer items-center justify-center rounded-[var(--radius-control)] bg-navy px-4 text-[14px] font-semibold text-white transition-colors hover:bg-navy-hover active:bg-navy-press">Cari mobil</button>
        </form>
    </div>

    <aside class="lg:col-span-5 lg:pl-8" aria-labelledby="isi-analisis">
        <div class="border-t-2 border-navy pt-3">
            <p id="isi-analisis" class="label-caps text-navy">Isi setiap analisis mobil</p>
            <ol class="mt-3">
                @foreach($inside as [$n, $title, $desc])
                    <li class="grid grid-cols-[36px_1fr] gap-x-3 border-b border-line py-3.5">
                        <span class="num text-[13px] text-gray">{{ $n }}</span>
                        <span>
                            <span class="font-ui block font-semibold text-navy">{{ $title }}</span>
                            <span class="block text-small text-ink-2">{{ $desc }}</span>
                        </span>
                    </li>
                @endforeach
            </ol>
        </div>
    </aside>
</section>

{{-- Mulai dari mana --}}
<section class="container-page" aria-labelledby="mulai">
    <h2 id="mulai" class="label-caps border-t border-line pt-3 text-ink-2">Mulai dari mana?</h2>
    <div class="mt-2 grid md:grid-cols-3 md:divide-x md:divide-line">
        @foreach($paths as $i => $p)
            <div class="border-b border-line py-6 md:border-b-0 {{ $i === 0 ? 'md:pr-8' : ($i === 1 ? 'md:px-8' : 'md:pl-8') }}">
                <h3 class="text-h3 font-semibold">{{ $p['title'] }}</h3>
                <p class="mt-2 text-ink-2">{{ $p['body'] }}</p>
                <a href="{{ $p['href'] }}" class="font-ui mt-4 inline-flex items-center gap-1.5 text-[14px] font-semibold text-teal-ink hover:underline hover:underline-offset-4">
                    {{ $p['cta'] }}
                    <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </a>
            </div>
        @endforeach
    </div>
</section>

{{-- Model yang dibahas --}}
<section class="container-page mt-20" aria-labelledby="model">
    <x-section-header
        label="Model yang kami bahas ({{ count($cars) }})"
        title="Setiap model dianalisis per generasi"
        lead="Model lain belum kami bahas. Kami memilih membahas sedikit model dengan data yang bisa dipertanggungjawabkan daripada banyak model dengan data karangan."
    />
    <div class="mt-6 grid gap-x-8 lg:grid-cols-2">
        @foreach($byBody as $g)
            <div class="mb-6">
                <p class="label-caps flex items-center gap-3 py-2 text-ink-2">
                    <x-body-icon :body="$g['body']" class="h-5 w-10" />
                    {{ \App\Support\Format::BODY_LABEL[$g['body']] ?? strtoupper($g['body']) }}
                </p>
                <ul>
                    @foreach($g['list'] as $c)
                        @php $price = $catalog->carPriceRange($c); @endphp
                        <li class="border-t border-line">
                            <a href="{{ route('mobil.show', $c['slug']) }}" class="group grid grid-cols-[1fr_auto] items-baseline gap-4 py-3">
                                <span>
                                    <span class="font-ui font-semibold text-navy group-hover:underline group-hover:underline-offset-4">{{ $catalog->carName($c) }}</span>
                                    <span class="ml-2 text-small text-ink-2">{{ \App\Support\Format::years($c['yearStart'], $c['yearEnd']) }}</span>
                                </span>
                                <span class="num text-small text-ink-2">{{ $price ? \App\Support\Format::rupiahRange($price) : '—' }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>
</section>

{{-- Cara menyusun data --}}
<section class="container-page mt-16" aria-labelledby="data">
    <x-section-header label="Cara kami menyusun data" title="Setiap angka punya keterangan asal-usulnya" />
    <dl class="mt-6 grid border-t border-line sm:grid-cols-2 lg:grid-cols-4">
        @foreach([
            ['verified', 'Terverifikasi', 'Dari sumber resmi yang bisa dicek.'],
            ['estimated', 'Estimasi', 'Rentang angka, dengan sumber dan tanggal.'],
            ['demo', 'Data demo', 'Contoh untuk prototipe. Tidak dipakai di versi final.'],
            ['unavailable', 'Belum ada data', 'Kami belum memilikinya, dan kami mengatakannya.'],
        ] as [$s, $label, $desc])
            <div class="border-b border-line py-5 sm:pr-6">
                <dt class="label-caps flex items-center gap-2 text-charcoal">
                    <x-status-mark :status="$s" />
                    {{ $label }}
                </dt>
                <dd class="mt-2 text-small text-ink-2">{{ $desc }}</dd>
            </div>
        @endforeach
    </dl>
    <a href="{{ route('metodologi') }}" class="font-ui mt-5 inline-flex items-center gap-1.5 text-[14px] font-semibold text-teal-ink hover:underline hover:underline-offset-4">
        Baca metodologi lengkap
        <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
    </a>
</section>

{{-- Batasan --}}
<section class="container-page mt-16" aria-labelledby="batasan">
    <div class="grid gap-6 border-l-2 border-navy py-1 pl-5 md:grid-cols-3 md:pl-8">
        <div>
            <h2 id="batasan" class="text-h3 font-semibold">Bukan tempat jual beli</h2>
            <p class="mt-1 text-small text-ink-2">Kami tidak menjual mobil dan tidak dibayar oleh penjual, jadi kami bebas menyebut kekurangan.</p>
        </div>
        <div>
            <h3 class="text-h3 font-semibold">Tidak menilai unit tertentu</h3>
            <p class="mt-1 text-small text-ink-2">Analisis berlaku untuk model dan generasi. Kondisi mobil yang Anda lihat tetap harus diperiksa langsung.</p>
        </div>
        <div>
            <h3 class="text-h3 font-semibold">Checklist bukan diagnosis</h3>
            <p class="mt-1 text-small text-ink-2">Checklist membantu Anda tahu apa yang perlu ditanyakan. Keputusan akhir tetap perlu mekanik.</p>
        </div>
    </div>
</section>
@endsection
