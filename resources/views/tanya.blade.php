@extends('layouts.app')

@section('title', 'Tanya Kawan')
@section('description', 'Tanyakan istilah otomotif, perbandingan model, atau hal yang perlu diperiksa sebelum membeli mobil bekas.')

@section('content')
<div class="container-page pt-10 md:pt-14">
    <p class="label-caps text-ink-2">Kawan AI</p>
    <h1 class="mt-2 text-h1-sm md:text-h1">Tanya seputar mobil bekas</h1>
    <p class="measure mt-2 text-ink-2">
        Ajukan pertanyaan dengan bahasa sehari-hari. Setiap jawaban memisahkan fakta katalog dari estimasi, menjelaskan istilah teknis, dan tidak mengarang data yang belum tersedia.
    </p>

    <div id="km-chat-root" class="mt-8 max-w-[780px]">
        {{-- Banner status mode --}}
        {{-- @if($mode === 'demo')
            <div data-chat-banner class="flex items-start gap-3 rounded-[var(--radius-control)] border-[1.5px] border-dashed border-demo-ink bg-white p-3.5 text-small text-demo-ink">
                <svg aria-hidden="true" class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                <div>
                    <p class="font-ui font-semibold text-charcoal">Mode demo aktif — menjawab dari katalog terkurasi lokal</p>
                    <p class="mt-0.5">
                        Belum ada API key eksternal yang dikonfigurasi di server. Kawan AI menjawab secara deterministik dari 10 model terkurasi Kawan Mobil, kamus istilah, dan panduan checklist. Untuk mengaktifkan model AI penuh, isi <code class="text-charcoal">GEMINI_API_KEY</code> atau <code class="text-charcoal">OPENAI_API_KEY</code> di file <code class="text-charcoal">.env</code>.
                    </p>
                </div>
            </div>
        @else
            <div data-chat-banner class="flex items-center gap-2 border-y border-line bg-white px-3.5 py-2.5 text-small text-teal-ink">
                <x-status-mark status="verified" />
                <span class="font-ui font-semibold">Terhubung ke layanan AI</span>
                <span class="text-ink-2">· Jawaban tetap dibatasi pada data katalog Kawan Mobil.</span>
            </div>
        @endif --}}

        {{-- Contoh pertanyaan --}}
        <section class="mt-6" aria-labelledby="h-contoh-tanya">
            <div class="flex items-baseline justify-between gap-2">
                <p id="h-contoh-tanya" class="label-caps text-ink-2">Contoh pertanyaan (klik untuk mencoba)</p>
                <button type="button" id="km-chat-clear" hidden class="font-ui inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-[var(--radius-control)] px-2.5 text-[13px] font-semibold text-charcoal hover:bg-navy/[0.06]">
                    <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                    Bersihkan percakapan
                </button>
            </div>
            <ul class="mt-2.5 flex flex-wrap gap-2">
                @foreach($sampleQuestions as $sq)
                    <li>
                        <button type="button" data-sample-q="{{ $sq }}" class="cursor-pointer rounded-[var(--radius-control)] border border-line bg-white px-3 py-2 text-left text-small text-charcoal transition-colors hover:border-navy disabled:opacity-50">
                            {{ $sq }}
                        </button>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- Daftar pesan --}}
        <div id="km-chat-messages" class="mt-8 space-y-8 border-t-2 border-navy pt-6" aria-live="polite" hidden></div>

        {{-- Form pertanyaan --}}
        <form id="km-chat-form" class="mt-8 border-t border-line pt-6" novalidate>
            <label for="tanya-input" class="label-caps mb-2 block text-ink-2">Tulis pertanyaan Anda</label>
            <div class="flex flex-col gap-2.5 sm:flex-row">
                <input
                    id="tanya-input"
                    type="text"
                    value=""
                    placeholder="Contoh: Budget 150 juta untuk keluarga, apa yang perlu dicek?"
                    maxlength="400"
                    class="h-11 flex-1 rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body text-charcoal placeholder:text-ink-2/70 focus:border-navy focus:outline-none"
                >
                <button type="submit" id="km-chat-submit" class="font-ui inline-flex h-11 shrink-0 cursor-pointer items-center justify-center gap-2 rounded-[var(--radius-control)] bg-navy px-4 text-[14px] font-semibold text-white hover:bg-navy-hover disabled:opacity-50">
                    <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                    <span>Tanyakan</span>
                </button>
            </div>
            <div class="mt-1.5 flex items-baseline justify-between gap-2">
                <span id="km-chat-hint" class="text-small text-ink-2">Maksimal 400 karakter. Tidak ada data pribadi yang disimpan.</span>
                <span id="tanya-err" role="alert" class="text-small font-medium text-red-ink" hidden></span>
                <span id="km-chat-count" class="num text-small text-ink-2">0/400</span>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    window.KAWAN_CHAT_INIT = {
        mode: @json($mode),
        initialQuery: @json($initialQuery),
        checklistUrl: @json(route('checklist.index')),
        mobilBaseUrl: @json(url('/mobil')),
    };
</script>
@endpush
