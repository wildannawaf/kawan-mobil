@extends('layouts.app')

@section('title', 'Tersimpan')
@section('description', 'Daftar mobil incaran dan sesi checklist yang Anda simpan di perangkat ini.')

@section('content')
<div class="container-page pt-10 md:pt-14">
    <p class="label-caps text-ink-2">Daftar pribadi</p>
    <h1 class="mt-2 text-h1-sm md:text-h1">Tersimpan di perangkat ini</h1>
    <p class="measure mt-2 text-ink-2">
        Semua daftar tersimpan di penyimpanan lokal browser Anda tanpa perlu login. Data ini tidak dikirim ke server.
    </p>

    <div id="km-saved-root" class="mt-8 space-y-14">
        <div class="text-small text-ink-2">Memuat daftar tersimpan…</div>
    </div>

    {{-- Template tersembunyi untuk baris mobil tersimpan --}}
    <template id="km-saved-empty">
        <x-empty-state title="Belum ada mobil yang disimpan">
            <p>Tekan tombol Simpan pada baris pencarian atau halaman analisis mobil untuk menaruh kandidat incaran Anda di sini.</p>
            <x-slot:actions>
                <a href="{{ route('mobil.index') }}" class="font-ui inline-flex h-11 items-center justify-center rounded-[var(--radius-control)] bg-navy px-4 text-[14px] font-semibold text-white hover:bg-navy-hover">Jelajahi daftar mobil</a>
            </x-slot:actions>
        </x-empty-state>
    </template>

    <div id="km-saved-pool" hidden>
        @foreach($cars as $car)
            <x-car-row :car="$car" />
        @endforeach
    </div>
</div>
@endsection

@push('scripts')
<script>
    window.KAWAN_CHECKLIST_META = @json($checklistMeta);
</script>
@endpush
