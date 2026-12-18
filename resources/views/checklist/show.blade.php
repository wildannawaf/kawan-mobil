@extends('layouts.app')

@section('title', 'Checklist ' . $def['title'])
@section('description', 'Lembar pemeriksaan mandiri untuk ' . $def['title'] . '. Simpan catatan kondisi unit dan lihat ringkasan temuan.')

@section('content')
<div id="km-checklist-runner" class="container-page pt-8 md:pt-12">
    <div class="text-small text-ink-2">Menyiapkan lembar pemeriksaan…</div>
</div>
@endsection

@push('scripts')
<script>
    window.KAWAN_CHECKLIST_DEF = @json($def);
    window.KAWAN_GENERAL_SLUG = @json($generalSlug);
    window.KAWAN_INITIAL_SESSION = @json($initialSessionId);
    window.KAWAN_CHECKLIST_HUB_URL = @json(route('checklist.index'));
    window.KAWAN_MODEL_URL = @json($def['slug'] !== $generalSlug ? route('mobil.show', $def['slug']) : null);
</script>
@endpush
