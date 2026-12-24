@extends('layouts.app')

@section('title', 'Tinjauan Checklist · Inspektor')

@section('content')
<div class="container-page pt-10 md:pt-14">
    <div class="flex flex-wrap items-end justify-between gap-4 border-b-2 border-navy pb-5">
        <div>
            <p class="label-caps text-amber-ink">Panel Inspektor / Mekanik</p>
            <h1 class="mt-1 text-h1-sm md:text-h1">Tinjauan temuan checklist pembeli</h1>
        </div>
        <a href="{{ route('dashboard') }}" class="font-ui text-[14px] font-semibold text-teal-ink underline underline-offset-4">← Kembali ke Workspace</a>
    </div>

    @if(session('status'))
        <div role="status" class="mt-6 border-l-4 border-teal bg-teal-tint px-4 py-3 text-small font-medium text-teal-ink">
            {{ session('status') }}
        </div>
    @endif

    <div class="mt-6 flex flex-wrap gap-2">
        <a href="{{ route('inspector.reviews.index') }}" class="font-ui rounded-[var(--radius-control)] border px-3 py-1.5 text-[13px] font-semibold {{ $statusFilter === 'all' ? 'border-navy bg-navy text-white' : 'border-line bg-white text-charcoal' }}">Semua</a>
        <a href="{{ route('inspector.reviews.index', ['status' => 'pending']) }}" class="font-ui rounded-[var(--radius-control)] border px-3 py-1.5 text-[13px] font-semibold {{ $statusFilter === 'pending' ? 'border-navy bg-navy text-white' : 'border-line bg-white text-charcoal' }}">Menunggu tinjauan</a>
        <a href="{{ route('inspector.reviews.index', ['status' => 'reviewed']) }}" class="font-ui rounded-[var(--radius-control)] border px-3 py-1.5 text-[13px] font-semibold {{ $statusFilter === 'reviewed' ? 'border-navy bg-navy text-white' : 'border-line bg-white text-charcoal' }}">Sudah ditinjau</a>
    </div>

    @if($reviews->isEmpty())
        <div class="mt-8 border-y border-line py-10 text-ink-2">
            Belum ada permintaan tinjauan checklist pada filter ini.
        </div>
    @else
        <ul class="mt-6 space-y-6">
            @foreach($reviews as $rev)
                <li class="border border-line border-l-4 {{ $rev->status === 'reviewed' ? 'border-l-teal' : 'border-l-amber' }} bg-white p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="label-caps text-ink-2">{{ $carNames[$rev->car_slug] ?? $rev->car_slug }} · Oleh {{ $rev->buyer?->name ?? 'Pembeli' }}</p>
                            <h2 class="mt-1 text-h3 font-semibold text-navy">{{ $rev->unit_name }}</h2>
                        </div>
                        <span class="label-caps rounded-[var(--radius-control)] px-2.5 py-1 !tracking-[0.04em] {{ $rev->status === 'reviewed' ? 'bg-teal-tint text-teal-ink' : 'bg-amber-tint text-amber-ink' }}">
                            {{ $rev->status === 'reviewed' ? 'Sudah ditinjau' : 'Menunggu tinjauan' }}
                        </span>
                    </div>

                    <p class="measure mt-3 text-body text-charcoal">{{ $rev->buyer_notes }}</p>

                    <form method="POST" action="{{ route('inspector.reviews.update', $rev) }}" class="mt-5 border-t border-line pt-4">
                        @csrf
                        @method('PATCH')
                        <label for="notes-{{ $rev->id }}" class="label-caps mb-1.5 block text-ink-2">Catatan teknis &amp; saran pengecekan bengkel</label>
                        <textarea id="notes-{{ $rev->id }}" name="inspector_notes" rows="3" required maxlength="1500" placeholder="Tuliskan kemungkinan penyebab, estimasi komponen yang perlu dicek langsung, atau saran negosiasi..." class="w-full rounded-[var(--radius-control)] border border-gray bg-white p-3 text-small text-charcoal">{{ old('inspector_notes', $rev->inspector_notes) }}</textarea>
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                            <span class="text-small text-ink-2">
                                @if($rev->reviewed_at)
                                    Terakhir ditinjau oleh {{ $rev->inspector?->name ?? 'Inspektor' }} ({{ $rev->reviewed_at->format('d M Y H:i') }})
                                @endif
                            </span>
                            <button type="submit" class="font-ui inline-flex h-9 cursor-pointer items-center rounded-[var(--radius-control)] bg-navy px-4 text-[13px] font-semibold text-white hover:bg-navy-hover">
                                {{ $rev->status === 'reviewed' ? 'Perbarui catatan' : 'Kirim tinjauan' }}
                            </button>
                        </div>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
</div>
@endsection
