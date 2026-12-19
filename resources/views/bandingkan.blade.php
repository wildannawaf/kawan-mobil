@extends('layouts.app')

@section('title', 'Bandingkan mobil')
@section('description', 'Bandingkan hingga tiga model mobil bekas secara berdampingan sesuai prioritas kebutuhan Anda.')

@section('content')
<div class="container-page pt-10 md:pt-14">
    <p class="label-caps text-ink-2">Perbandingan</p>
    <h1 class="mt-2 text-h1-sm md:text-h1">Bandingkan hingga tiga mobil</h1>
    <p class="measure mt-2 text-ink-2">
        Pilih prioritas kebutuhan Anda untuk menyoroti baris yang paling relevan dan melihat kesimpulan berdasarkan data yang tersedia.
    </p>

    <div id="km-compare-root" class="mt-8">
        <div class="mt-10 text-small text-ink-2">Memuat daftar perbandingan…</div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    window.KAWAN_COMPARE_DATA = {
        cars: @json($cars),
        priorities: @json($priorities),
        groups: @json($groups),
        statusLabels: @json(\App\Support\Format::STATUS_LABEL),
        transmissionLabels: @json(\App\Support\Format::TRANSMISSION_LABEL),
    };
</script>
@endpush
