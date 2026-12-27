@extends('layouts.app')

@section('title', 'Tambah Model Mobil · Kurator Data')

@section('content')
<div class="container-page pt-10 md:pt-14">
    <div class="flex flex-wrap items-end justify-between gap-4 border-b-2 border-navy pb-5">
        <div>
            <p class="label-caps text-teal-ink">Panel Kurator Data</p>
            <h1 class="mt-1 text-h1-sm md:text-h1">Tambah model mobil baru</h1>
            <p class="measure mt-2 text-ink-2">Data yang ditambahkan langsung muncul di Cari Mobil, Bandingkan, Checklist, dan Kawan AI.</p>
        </div>
        <a href="{{ route('curator.catalog') }}" class="font-ui text-[14px] font-semibold text-teal-ink underline underline-offset-4">← Kembali ke Audit Katalog</a>
    </div>

    <form method="POST" action="{{ route('curator.cars.store') }}" class="mt-8 max-w-[920px] space-y-10">
        @csrf

        @if($errors->any())
            <div role="alert" class="border-l-4 border-red bg-red-tint p-4 text-small text-red-ink">
                <p class="font-ui font-semibold">Periksa kembali isian berikut:</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- 01 Identitas --}}
        <section>
            <x-section-header number="01" label="Identitas Model" title="Informasi dasar generasi mobil" />
            <div class="mt-5 border-y border-line bg-white p-6">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="brand" class="label-caps mb-1.5 block text-ink-2">Merek *</label>
                        <input id="brand" name="brand" type="text" value="{{ old('brand') }}" required maxlength="40" placeholder="Toyota" class="h-10 w-full rounded-[var(--radius-control)] border border-gray px-3 text-body">
                    </div>
                    <div>
                        <label for="model" class="label-caps mb-1.5 block text-ink-2">Model *</label>
                        <input id="model" name="model" type="text" value="{{ old('model') }}" required maxlength="60" placeholder="Yaris" class="h-10 w-full rounded-[var(--radius-control)] border border-gray px-3 text-body">
                    </div>
                    <div>
                        <label for="generation" class="label-caps mb-1.5 block text-ink-2">Generasi</label>
                        <input id="generation" name="generation" type="text" value="{{ old('generation') }}" maxlength="60" placeholder="XP150 Facelift" class="h-10 w-full rounded-[var(--radius-control)] border border-gray px-3 text-body">
                    </div>
                    <div>
                        <label for="body" class="label-caps mb-1.5 block text-ink-2">Jenis Bodi *</label>
                        <select id="body" name="body" required class="h-10 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body">
                            @foreach(['hatchback' => 'Hatchback', 'mpv' => 'MPV', 'suv' => 'SUV', 'sedan' => 'Sedan'] as $bVal => $bLbl)
                                <option value="{{ $bVal }}" @selected(old('body') === $bVal)>{{ $bLbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="year_start" class="label-caps mb-1.5 block text-ink-2">Tahun Mulai *</label>
                        <input id="year_start" name="year_start" type="number" value="{{ old('year_start', 2018) }}" required min="1980" max="2035" class="num h-10 w-full rounded-[var(--radius-control)] border border-gray px-3 text-body">
                    </div>
                    <div>
                        <label for="year_end" class="label-caps mb-1.5 block text-ink-2">Tahun Selesai (kosong = masih ada)</label>
                        <input id="year_end" name="year_end" type="number" value="{{ old('year_end') }}" min="1980" max="2035" placeholder="2022" class="num h-10 w-full rounded-[var(--radius-control)] border border-gray px-3 text-body">
                    </div>
                    <div>
                        <label for="seats" class="label-caps mb-1.5 block text-ink-2">Jumlah Kursi *</label>
                        <input id="seats" name="seats" type="number" value="{{ old('seats', 5) }}" required min="2" max="12" class="num h-10 w-full rounded-[var(--radius-control)] border border-gray px-3 text-body">
                    </div>
                </div>
                <div class="mt-4">
                    <label for="summary" class="label-caps mb-1.5 block text-ink-2">Ringkasan (1–3 kalimat) *</label>
                    <textarea id="summary" name="summary" rows="2" required maxlength="500" placeholder="Hatchback kompak dengan mesin 1.5L yang terkenal awet dan mudah dirawat..." class="w-full rounded-[var(--radius-control)] border border-gray p-3 text-body">{{ old('summary') }}</textarea>
                </div>
            </div>
        </section>

        {{-- 02 Varian Utama & Harga --}}
        <section>
            <x-section-header number="02" label="Varian &amp; Estimasi Biaya" title="Spesifikasi mesin, harga pasar, dan biaya rutin" />
            <div class="mt-5 border-y border-line bg-white p-6">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="variant_name" class="label-caps mb-1.5 block text-ink-2">Nama Varian *</label>
                        <input id="variant_name" name="variant_name" type="text" value="{{ old('variant_name') }}" required maxlength="60" placeholder="1.5 TRD Sportivo" class="h-10 w-full rounded-[var(--radius-control)] border border-gray px-3 text-body">
                    </div>
                    <div>
                        <label for="variant_transmission" class="label-caps mb-1.5 block text-ink-2">Transmisi *</label>
                        <select id="variant_transmission" name="variant_transmission" required class="h-10 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body">
                            <option value="automatic" @selected(old('variant_transmission') === 'automatic')>Otomatis</option>
                            <option value="manual" @selected(old('variant_transmission') === 'manual')>Manual</option>
                        </select>
                    </div>
                    <div>
                        <label for="variant_transmission_label" class="label-caps mb-1.5 block text-ink-2">Label Transmisi *</label>
                        <input id="variant_transmission_label" name="variant_transmission_label" type="text" value="{{ old('variant_transmission_label', 'CVT') }}" required maxlength="40" placeholder="CVT / 4-speed A/T" class="h-10 w-full rounded-[var(--radius-control)] border border-gray px-3 text-body">
                    </div>
                    <div>
                        <label for="variant_fuel" class="label-caps mb-1.5 block text-ink-2">Bahan Bakar *</label>
                        <select id="variant_fuel" name="variant_fuel" required class="h-10 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body">
                            <option value="bensin" @selected(old('variant_fuel') === 'bensin')>Bensin</option>
                            <option value="diesel" @selected(old('variant_fuel') === 'diesel')>Diesel</option>
                            <option value="hybrid" @selected(old('variant_fuel') === 'hybrid')>Hybrid</option>
                        </select>
                    </div>
                    <div>
                        <label for="engine_cc" class="label-caps mb-1.5 block text-ink-2">Kapasitas Mesin (cc) *</label>
                        <input id="engine_cc" name="engine_cc" type="number" value="{{ old('engine_cc', 1496) }}" required min="600" max="6000" class="num h-10 w-full rounded-[var(--radius-control)] border border-gray px-3 text-body">
                    </div>
                    <div>
                        <label for="power_ps" class="label-caps mb-1.5 block text-ink-2">Tenaga (PS) *</label>
                        <input id="power_ps" name="power_ps" type="number" value="{{ old('power_ps', 107) }}" required min="30" max="600" class="num h-10 w-full rounded-[var(--radius-control)] border border-gray px-3 text-body">
                    </div>
                    <div>
                        <label for="price_min_jt" class="label-caps mb-1.5 block text-ink-2">Harga Min (Juta Rp) *</label>
                        <input id="price_min_jt" name="price_min_jt" type="number" step="1" value="{{ old('price_min_jt') }}" required min="20" max="3000" placeholder="145" class="num h-10 w-full rounded-[var(--radius-control)] border border-gray px-3 text-body">
                    </div>
                    <div>
                        <label for="price_max_jt" class="label-caps mb-1.5 block text-ink-2">Harga Maks (Juta Rp) *</label>
                        <input id="price_max_jt" name="price_max_jt" type="number" step="1" value="{{ old('price_max_jt') }}" required min="20" max="3000" placeholder="175" class="num h-10 w-full rounded-[var(--radius-control)] border border-gray px-3 text-body">
                    </div>
                    <div>
                        <label for="fuel_min" class="label-caps mb-1.5 block text-ink-2">BBM Min (km/l)</label>
                        <input id="fuel_min" name="fuel_min" type="number" step="0.5" value="{{ old('fuel_min') }}" placeholder="10" class="num h-10 w-full rounded-[var(--radius-control)] border border-gray px-3 text-body">
                    </div>
                    <div>
                        <label for="fuel_max" class="label-caps mb-1.5 block text-ink-2">BBM Maks (km/l)</label>
                        <input id="fuel_max" name="fuel_max" type="number" step="0.5" value="{{ old('fuel_max') }}" placeholder="14" class="num h-10 w-full rounded-[var(--radius-control)] border border-gray px-3 text-body">
                    </div>
                    <div>
                        <label for="tax_min_jt" class="label-caps mb-1.5 block text-ink-2">PKB Min (Juta/thn)</label>
                        <input id="tax_min_jt" name="tax_min_jt" type="number" step="0.1" value="{{ old('tax_min_jt') }}" placeholder="2.5" class="num h-10 w-full rounded-[var(--radius-control)] border border-gray px-3 text-body">
                    </div>
                    <div>
                        <label for="tax_max_jt" class="label-caps mb-1.5 block text-ink-2">PKB Maks (Juta/thn)</label>
                        <input id="tax_max_jt" name="tax_max_jt" type="number" step="0.1" value="{{ old('tax_max_jt') }}" placeholder="3.2" class="num h-10 w-full rounded-[var(--radius-control)] border border-gray px-3 text-body">
                    </div>
                    <div>
                        <label for="service_min_jt" class="label-caps mb-1.5 block text-ink-2">Servis Min (Juta/thn)</label>
                        <input id="service_min_jt" name="service_min_jt" type="number" step="0.1" value="{{ old('service_min_jt') }}" placeholder="1.8" class="num h-10 w-full rounded-[var(--radius-control)] border border-gray px-3 text-body">
                    </div>
                    <div>
                        <label for="service_max_jt" class="label-caps mb-1.5 block text-ink-2">Servis Maks (Juta/thn)</label>
                        <input id="service_max_jt" name="service_max_jt" type="number" step="0.1" value="{{ old('service_max_jt') }}" placeholder="3.0" class="num h-10 w-full rounded-[var(--radius-control)] border border-gray px-3 text-body">
                    </div>
                </div>
            </div>
        </section>

        {{-- 03 Analisis & Kesimpulan --}}
        <section>
            <x-section-header number="03" label="Analisis &amp; Kesimpulan" title="Kelebihan, kekurangan, dan poin wajib cek (1 baris = 1 poin)" />
            <div class="mt-5 border-y border-line bg-white p-6">
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="pros_lines" class="label-caps mb-1.5 block text-ink-2">Kelebihan (format: Judul: Penjelasan) *</label>
                        <textarea id="pros_lines" name="pros_lines" rows="3" required placeholder="Mesin bandel: Mesin 2NR-FE terkenal minim keluhan jika servis rutin." class="w-full rounded-[var(--radius-control)] border border-gray p-3 text-small">{{ old('pros_lines') }}</textarea>
                    </div>
                    <div>
                        <label for="cons_lines" class="label-caps mb-1.5 block text-ink-2">Kekurangan (format: Judul: Penjelasan) *</label>
                        <textarea id="cons_lines" name="cons_lines" rows="3" required placeholder="Radius putar lebar: Kurang lincah saat putar balik di jalan sempit." class="w-full rounded-[var(--radius-control)] border border-gray p-3 text-small">{{ old('cons_lines') }}</textarea>
                    </div>
                    <div>
                        <label for="suitable_for" class="label-caps mb-1.5 block text-ink-2">Cocok Untuk *</label>
                        <textarea id="suitable_for" name="suitable_for" rows="2" required placeholder="Pemakaian harian di kota&#10;Pembeli mobil pertama" class="w-full rounded-[var(--radius-control)] border border-gray p-3 text-small">{{ old('suitable_for') }}</textarea>
                    </div>
                    <div>
                        <label for="not_suitable_for" class="label-caps mb-1.5 block text-ink-2">Kurang Cocok Untuk *</label>
                        <textarea id="not_suitable_for" name="not_suitable_for" rows="2" required placeholder="Keluarga yang butuh 7 kursi" class="w-full rounded-[var(--radius-control)] border border-gray p-3 text-small">{{ old('not_suitable_for') }}</textarea>
                    </div>
                    <div>
                        <label for="main_risks" class="label-caps mb-1.5 block text-ink-2">Risiko Utama *</label>
                        <textarea id="main_risks" name="main_risks" rows="2" required placeholder="Oli CVT yang jarang diganti pemilik lama" class="w-full rounded-[var(--radius-control)] border border-gray p-3 text-small">{{ old('main_risks') }}</textarea>
                    </div>
                    <div>
                        <label for="must_check" class="label-caps mb-1.5 block text-ink-2">Wajib Diperiksa *</label>
                        <textarea id="must_check" name="must_check" rows="2" required placeholder="Riwayat ganti oli transmisi CVT&#10;Kondisi kaki-kaki depan" class="w-full rounded-[var(--radius-control)] border border-gray p-3 text-small">{{ old('must_check') }}</textarea>
                    </div>
                </div>

                <div class="mt-5">
                    <p class="label-caps mb-2 text-ink-2">Kecocokan Kebutuhan (untuk fitur Bandingkan)</p>
                    <div class="flex flex-wrap gap-4 text-small">
                        @foreach(['irit' => 'Irit BBM', 'kabin-luas' => 'Kabin luas', 'perawatan-murah' => 'Perawatan murah', 'perjalanan-jauh' => 'Perjalanan jauh', 'kota' => 'Pemakaian kota'] as $gfVal => $gfLbl)
                            <label class="inline-flex items-center gap-1.5">
                                <input type="checkbox" name="good_for[]" value="{{ $gfVal }}" @checked(in_array($gfVal, old('good_for', []), true)) class="size-4 rounded border-gray">
                                <span>{{ $gfLbl }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        {{-- 04 Sumber --}}
        <section>
            <x-section-header number="04" label="Integritas Data" title="Sumber rujukan" />
            <div class="mt-5 grid gap-4 border-y border-line bg-white p-6 sm:grid-cols-2">
                <div>
                    <label for="source_title" class="label-caps mb-1.5 block text-ink-2">Judul Sumber Rujukan *</label>
                    <input id="source_title" name="source_title" type="text" value="{{ old('source_title') }}" required maxlength="160" placeholder="Arsip Brosur Resmi PT Toyota-Astra Motor" class="h-10 w-full rounded-[var(--radius-control)] border border-gray px-3 text-body">
                </div>
                <div>
                    <label for="source_publisher" class="label-caps mb-1.5 block text-ink-2">Penerbit / Sumber *</label>
                    <input id="source_publisher" name="source_publisher" type="text" value="{{ old('source_publisher') }}" required maxlength="100" placeholder="Toyota-Astra Motor / Riset Pasar" class="h-10 w-full rounded-[var(--radius-control)] border border-gray px-3 text-body">
                </div>
            </div>
        </section>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="font-ui inline-flex h-11 cursor-pointer items-center rounded-[var(--radius-control)] bg-navy px-5 text-[14px] font-semibold text-white hover:bg-navy-hover">
                Simpan model ke katalog
            </button>
            <a href="{{ route('curator.catalog') }}" class="font-ui inline-flex h-11 items-center rounded-[var(--radius-control)] border border-gray bg-white px-4 text-[14px] font-semibold text-charcoal hover:bg-muted-bg">
                Batal
            </a>
        </div>
    </form>
</div>
@endsection
