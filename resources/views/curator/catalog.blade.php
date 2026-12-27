@extends('layouts.app')

@section('title', 'Audit Katalog · Kurator Data')

@section('content')
<div class="container-page pt-10 md:pt-14">
    <div class="flex flex-wrap items-end justify-between gap-4 border-b-2 border-navy pb-5">
        <div>
            <p class="label-caps text-teal-ink">Panel Kurator Data</p>
            <h1 class="mt-1 text-h1-sm md:text-h1">Integritas data katalog &amp; kamus istilah</h1>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('dashboard') }}" class="font-ui text-[14px] font-semibold text-teal-ink underline underline-offset-4">← Kembali ke Workspace</a>

        </div>
    </div>

    @if(session('status'))
        <div role="status" class="mt-6 border-l-4 border-teal bg-teal-tint px-4 py-3 text-small font-medium text-teal-ink">
            {{ session('status') }}
        </div>
    @endif

    {{-- Audit status data per model --}}
    <section class="mt-10" aria-labelledby="h-audit">
        <x-section-header
            id="h-audit"
            number="01"
            label="Audit Katalog ({{ count($audit) }} model)"
            title="Ringkasan status data per generasi"
            lead="Memantau kelengkapan data terverifikasi, estimasi, dan poin yang belum memiliki sumber."
        />
        <a href="{{ route('curator.cars.create') }}" class="font-ui inline-flex h-10 items-center gap-1.5 rounded-[var(--radius-control)] bg-navy px-4 text-[14px] font-semibold text-white hover:bg-navy-hover">
                + Tambah Model Mobil
            </a>
        <div class="mt-5 overflow-x-auto border-t border-line bg-white">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="border-b-2 border-navy">
                        <th class="label-caps px-4 py-3 text-ink-2">Model</th>
                        <th class="label-caps px-4 py-3 text-teal-ink">Terverifikasi</th>
                        <th class="label-caps px-4 py-3 text-ink-2">Estimasi</th>
                        <th class="label-caps px-4 py-3 text-amber-ink">Belum ada data</th>
                        <th class="label-caps px-4 py-3 text-ink-2">Penyakit / Checklist</th>
                        <th class="label-caps px-4 py-3 text-ink-2">Sumber</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach($audit as $row)
                        <tr>
                            <td class="px-4 py-3">
                                <a href="{{ route('mobil.show', $row['car']['slug']) }}" class="font-ui font-semibold text-navy hover:underline">{{ $row['name'] }}</a>
                                <span class="block text-small text-ink-2">{{ \App\Support\Format::years($row['car']['yearStart'], $row['car']['yearEnd']) }}</span>
                            </td>
                            <td class="num px-4 py-3 text-teal-ink">{{ $row['counts']['verified'] }}</td>
                            <td class="num px-4 py-3">{{ $row['counts']['estimated'] }}</td>
                            <td class="num px-4 py-3 {{ $row['counts']['unavailable'] > 0 ? 'text-amber-ink' : 'text-ink-2' }}">{{ $row['counts']['unavailable'] }}</td>
                            <td class="num px-4 py-3 text-small">{{ $row['problemsCount'] }} penyakit · {{ $row['checklistFocusCount'] }} checklist</td>
                            <td class="num px-4 py-3 text-small">{{ $row['sourcesCount'] }} rujukan</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Kelola Kamus Istilah --}}
    <section class="mt-14 grid gap-10 lg:grid-cols-12" aria-labelledby="h-glosarium">
        <div class="lg:col-span-5">
            <x-section-header
                id="h-glosarium"
                number="02"
                label="Kamus Istilah ({{ count($glossary) }})"
                title="Tambah atau perbarui istilah"
                lead="Definisi ditulis singkat dan mudah dipahami pembeli awam tanpa istilah baru."
            />
            <form method="POST" action="{{ route('curator.glossary.store') }}" class="mt-5 space-y-4 border-y border-line bg-white p-5">
                @csrf
                <div>
                    <label for="term" class="label-caps mb-1.5 block text-ink-2">Nama istilah</label>
                    <input id="term" name="term" type="text" value="{{ old('term') }}" required maxlength="60" placeholder="Contoh: Overheat" class="h-11 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body text-charcoal">
                    @error('term')<p class="mt-1 text-small text-red-ink">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="definition" class="label-caps mb-1.5 block text-ink-2">Definisi sederhana</label>
                    <textarea id="definition" name="definition" rows="4" required maxlength="500" placeholder="Jelaskan artinya dalam bahasa sehari-hari..." class="w-full rounded-[var(--radius-control)] border border-gray bg-white p-3 text-body text-charcoal">{{ old('definition') }}</textarea>
                    @error('definition')<p class="mt-1 text-small text-red-ink">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="font-ui inline-flex h-11 cursor-pointer items-center rounded-[var(--radius-control)] bg-navy px-4 text-[14px] font-semibold text-white hover:bg-navy-hover">
                    Simpan istilah
                </button>
            </form>
        </div>

        <div class="lg:col-span-7">
            <p class="label-caps border-b-2 border-navy pb-2 text-ink-2">Daftar istilah aktif</p>
            <dl class="divide-y divide-line border-b border-line">
                @foreach($glossary as $key => $entry)
                    <div class="grid gap-2 py-3.5 sm:grid-cols-[160px_1fr]">
                        <dt class="font-ui font-semibold text-navy">{{ $entry['term'] }}</dt>
                        <dd class="text-small text-charcoal">{{ $entry['definition'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>
</div>
@endsection
