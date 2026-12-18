@extends('layouts.app')

@section('title', 'Checklist pemeriksaan mobil bekas')
@section('description', 'Checklist pemeriksaan mandiri 9 kategori untuk memeriksa kondisi fisik, dokumen, dan test drive mobil bekas.')

@section('content')
@php $catalog = app(\App\Services\CatalogService::class); @endphp
<div class="container-page pt-10 md:pt-14">
    <p class="label-caps text-ink-2">Pemeriksaan mandiri</p>
    <h1 class="mt-2 text-h1-sm md:text-h1">Checklist pemeriksaan unit bekas</h1>
    <p class="measure mt-2 text-ink-2">
        Gunakan di HP saat melihat mobil langsung. Checklist ini membantu Anda mengingat bagian yang penting untuk diamati dan ditanyakan ke mekanik — bukan pengganti inspeksi bengkel.
    </p>

    <div class="mt-8 space-y-14">
        {{-- Mulai pemeriksaan baru --}}
        <section class="grid gap-6 border-y border-line bg-white p-5 md:grid-cols-12 md:items-end md:p-6">
            <div class="md:col-span-7">
                <label for="pilih-mobil-cek" class="label-caps mb-2 block text-ink-2">Mulai lembar pemeriksaan baru</label>
                <select id="pilih-mobil-cek" class="h-11 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body text-charcoal focus:border-navy focus:outline-none">
                    <option value="{{ $generalSlug }}">Checklist umum — untuk semua merek &amp; model ({{ count($generalDef['items']) }} poin)</option>
                    @foreach($cars as $c)
                        <option value="{{ $c['slug'] }}">
                            {{ $catalog->carName($c) }} ({{ \App\Support\Format::years($c['yearStart'], $c['yearEnd']) }}) — +{{ count($c['checklistFocus'] ?? []) }} poin khusus
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-5">
                <button type="button" id="km-start-checklist" class="font-ui inline-flex h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-[var(--radius-control)] bg-navy px-4 text-[14px] font-semibold text-white hover:bg-navy-hover sm:w-auto">
                    <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/></svg>
                    Mulai pemeriksaan
                </button>
            </div>
        </section>

        {{-- Sesi tersimpan di browser --}}
        <section id="km-checklist-sessions" aria-labelledby="h-sesi" hidden></section>

        {{-- Daftar shortcut per model --}}
        <section aria-labelledby="h-per-model">
            <x-section-header
                id="h-per-model"
                label="Checklist khusus per model"
                title="Tambahan poin penyakit umum"
                lead="Membuka checklist dari salah satu model di bawah akan menyisipkan pemeriksaan komponen yang sering bermasalah pada generasi tersebut."
            />
            <ul class="mt-4 divide-y divide-line border-b border-line">
                @foreach($cars as $car)
                    <li>
                        <a href="{{ route('checklist.show', $car['slug']) }}" class="group flex flex-wrap items-center justify-between gap-4 py-4">
                            <div class="flex items-center gap-4">
                                <x-body-icon :body="$car['body']" />
                                <div>
                                    <p class="font-ui text-[16px] font-semibold text-navy group-hover:underline group-hover:underline-offset-4">
                                        {{ $catalog->carName($car) }}
                                        <span class="font-normal text-ink-2">({{ \App\Support\Format::years($car['yearStart'], $car['yearEnd']) }})</span>
                                    </p>
                                    <p class="text-small text-ink-2">
                                        @if(count($car['checklistFocus'] ?? []) > 0)
                                            {{ count($generalDef['items']) }} poin umum + {{ count($car['checklistFocus']) }} poin khusus model ini
                                        @else
                                            {{ count($generalDef['items']) }} poin umum (belum ada poin khusus terverifikasi)
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <span class="font-ui inline-flex items-center gap-1 text-small font-semibold text-teal-ink">
                                Buka checklist
                                <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- Sembilan kategori pemeriksaan --}}
        <section aria-labelledby="h-kategori">
            <x-section-header id="h-kategori" label="Cakupan pemeriksaan" title="Sembilan kategori yang diperiksa" />
            <div class="mt-4 grid gap-x-8 gap-y-4 border-t border-line pt-4 sm:grid-cols-3">
                @foreach($generalDef['categories'] as $cat)
                    @php $count = count(array_filter($generalDef['items'], static fn ($i) => $i['category'] === $cat['id'])); @endphp
                    <div class="border-b border-line pb-3">
                        <p class="font-ui font-semibold text-navy">
                            {{ $cat['label'] }} <span class="num text-small text-ink-2">({{ $count }})</span>
                        </p>
                        <p class="text-small text-ink-2">{{ $cat['critical'] ? 'Berkaitan keselamatan atau legalitas' : 'Kondisi fisik dan fungsi' }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
    window.KAWAN_CHECKLIST_META = @json($checklistMeta);
    window.KAWAN_GENERAL_SLUG = @json($generalSlug);
</script>
@endpush
