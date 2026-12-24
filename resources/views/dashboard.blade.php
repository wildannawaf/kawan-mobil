@extends('layouts.app')

@section('title', 'Workspace · ' . $user->role->label())

@section('content')
@php $catalog = app(\App\Services\CatalogService::class); @endphp
<div class="container-page pt-10 md:pt-14">
    <div class="flex flex-wrap items-start justify-between gap-4 border-b-2 border-navy pb-6">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <p class="label-caps text-ink-2">Workspace Pengguna</p>
                <span class="label-caps rounded-[var(--radius-control)] px-2.5 py-1 !tracking-[0.04em] {{ $user->role->badgeClass() }}">
                    {{ $user->role->label() }}
                </span>
            </div>
            <h1 class="mt-2 text-h1-sm md:text-h1">Halo, {{ $user->name }}</h1>
            <p class="measure mt-1 text-ink-2">{{ $user->role->description() }}</p>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="font-ui inline-flex h-10 cursor-pointer items-center rounded-[var(--radius-control)] border border-gray bg-white px-4 text-[13px] font-semibold text-charcoal hover:bg-muted-bg">
                Keluar
            </button>
        </form>
    </div>

    @if(session('status'))
        <div role="status" class="mt-6 border-l-4 border-teal bg-teal-tint px-4 py-3 text-small font-medium text-teal-ink">
            {{ session('status') }}
        </div>
    @endif

    {{-- Navigasi khusus role --}}
    <section class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @can('manage-users')
            <a href="{{ route('admin.users.index') }}" class="group border border-line border-t-2 border-t-navy bg-white p-5 transition-colors hover:bg-muted-bg/50">
                <p class="label-caps text-ink-2">Administrator</p>
                <h2 class="mt-1 text-h3 font-semibold group-hover:underline">Kelola Pengguna &amp; Role</h2>
                <p class="mt-2 text-small text-ink-2">Total {{ $stats['users'] ?? 0 }} akun terdaftar. Atur role Admin, Kurator, Inspektor, dan Pembeli.</p>
            </a>
        @endcan

        @can('curate-catalog')
            <a href="{{ route('curator.catalog') }}" class="group border border-line border-t-2 border-t-teal bg-white p-5 transition-colors hover:bg-muted-bg/50">
                <p class="label-caps text-teal-ink">Kurator Data</p>
                <h2 class="mt-1 text-h3 font-semibold group-hover:underline">Audit Katalog &amp; Glosarium</h2>
                <p class="mt-2 text-small text-ink-2">Pantau status data ({{ $stats['cars'] ?? count($cars) }} model) dan kelola kamus istilah otomotif.</p>
            </a>
        @endcan

        @can('inspect-units')
            <a href="{{ route('inspector.reviews.index') }}" class="group border border-line border-t-2 border-t-amber bg-white p-5 transition-colors hover:bg-muted-bg/50">
                <p class="label-caps text-amber-ink">Inspektor / Mekanik</p>
                <h2 class="mt-1 text-h3 font-semibold group-hover:underline">Tinjauan Checklist Pembeli</h2>
                <p class="mt-2 text-small text-ink-2">{{ $stats['pendingReviews'] ?? 0 }} permintaan menunggu catatan teknis Anda.</p>
            </a>
        @endcan

        <a href="{{ route('checklist.index') }}" class="group border border-line bg-white p-5 transition-colors hover:bg-muted-bg/50">
            <p class="label-caps text-ink-2">Alat Cek Unit</p>
            <h2 class="mt-1 text-h3 font-semibold group-hover:underline">Checklist Pemeriksaan</h2>
            <p class="mt-2 text-small text-ink-2">Buka lembar pemeriksaan mandiri 9 kategori untuk mengecek unit di lapangan.</p>
        </a>

        <a href="{{ route('tersimpan') }}" class="group border border-line bg-white p-5 transition-colors hover:bg-muted-bg/50">
            <p class="label-caps text-ink-2">Daftar Lokal</p>
            <h2 class="mt-1 text-h3 font-semibold group-hover:underline">Mobil Tersimpan</h2>
            <p class="mt-2 text-small text-ink-2">Lihat kandidat mobil incaran dan sesi checklist di perangkat ini.</p>
        </a>
    </section>

    {{-- Form & Riwayat Tinjauan Inspektor (Pembeli & Admin) --}}
    @can('request-inspection')
        <section class="mt-12 grid gap-10 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <x-section-header
                    number="01"
                    label="Konsultasi Inspektor"
                    title="Ajukan tinjauan unit ke mekanik"
                    lead="Kirimkan temuan dari checklist lapangan Anda agar Inspektor mitra memberi masukan teknis sebelum Anda menawar."
                />
                <form method="POST" action="{{ route('reviews.store') }}" class="mt-5 space-y-4 border-y border-line bg-white p-5">
                    @csrf
                    <div>
                        <label for="car_slug" class="label-caps mb-1.5 block text-ink-2">Model mobil</label>
                        <select id="car_slug" name="car_slug" required class="h-11 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body text-charcoal">
                            @foreach($cars as $c)
                                <option value="{{ $c['slug'] }}" @selected(old('car_slug') === $c['slug'])>{{ $catalog->carName($c) }}</option>
                            @endforeach
                        </select>
                        @error('car_slug')<p class="mt-1 text-small text-red-ink">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="unit_name" class="label-caps mb-1.5 block text-ink-2">Identitas / lokasi unit</label>
                        <input id="unit_name" name="unit_name" type="text" value="{{ old('unit_name') }}" required maxlength="120" placeholder="Contoh: Avanza Veloz 2018 Putih — Rungkut" class="h-11 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body text-charcoal">
                        @error('unit_name')<p class="mt-1 text-small text-red-ink">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="buyer_notes" class="label-caps mb-1.5 block text-ink-2">Temuan checklist / pertanyaan Anda</label>
                        <textarea id="buyer_notes" name="buyer_notes" rows="4" required maxlength="1000" placeholder="Contoh: Mesin halus saat dingin, tapi saat belok patah setir bunyi tek-tek dan oli transmisi belum pernah diganti." class="w-full rounded-[var(--radius-control)] border border-gray bg-white p-3 text-body text-charcoal">{{ old('buyer_notes') }}</textarea>
                        @error('buyer_notes')<p class="mt-1 text-small text-red-ink">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="font-ui inline-flex h-11 cursor-pointer items-center rounded-[var(--radius-control)] bg-navy px-4 text-[14px] font-semibold text-white hover:bg-navy-hover">
                        Kirim ke Inspektor
                    </button>
                </form>
            </div>

            <div class="lg:col-span-7">
                <x-section-header
                    number="02"
                    label="Riwayat pengajuan ({{ $myReviews->count() }})"
                    title="Catatan dari Inspektor"
                />
                @if($myReviews->isEmpty())
                    <p class="mt-4 border-y border-line py-8 text-small text-ink-2">Anda belum pernah mengirim permintaan tinjauan unit.</p>
                @else
                    <ul class="mt-4 divide-y divide-line border-b border-line">
                        @foreach($myReviews as $rev)
                            <li class="py-5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="font-ui text-[16px] font-semibold text-navy">{{ $rev->unit_name }}</p>
                                    <span class="label-caps rounded-[var(--radius-control)] px-2 py-0.5 !tracking-[0.04em] {{ $rev->status === 'reviewed' ? 'bg-teal-tint text-teal-ink' : 'bg-amber-tint text-amber-ink' }}">
                                        {{ $rev->status === 'reviewed' ? 'Sudah ditinjau' : 'Menunggu inspektor' }}
                                    </span>
                                </div>
                                <p class="mt-2 text-small text-charcoal">{{ $rev->buyer_notes }}</p>
                                @if($rev->inspector_notes)
                                    <div class="mt-3 border-l-2 border-teal bg-white p-3 text-small">
                                        <p class="font-ui font-semibold text-teal-ink">Catatan Inspektor ({{ $rev->inspector?->name ?? 'Mekanik' }}):</p>
                                        <p class="mt-1 text-charcoal">{{ $rev->inspector_notes }}</p>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    @endcan
</div>
@endsection
