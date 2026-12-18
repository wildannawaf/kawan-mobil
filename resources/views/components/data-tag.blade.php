@props([
    'status' => 'estimated',
    'note' => null,
    'sourceIds' => [],
    'sources' => [],
    'compact' => false,
    'align' => 'end',
])
@php
    $statusLabel = \App\Support\Format::STATUS_LABEL[$status] ?? 'Estimasi';
    $explain = \App\Support\Format::STATUS_EXPLAIN[$status] ?? '';
    $tone = match($status) {
        'verified' => 'text-teal-ink',
        'demo' => 'text-demo-ink',
        default => 'text-ink-2',
    };
    $label = ($compact && $status === 'demo') ? 'Demo' : (($compact && $status === 'unavailable') ? '' : $statusLabel);
    $refs = array_values(array_filter($sources, static fn ($s) => in_array($s['id'] ?? '', $sourceIds ?? [], true)));
    $alignClass = $align === 'start' ? 'left-0' : 'right-0';
@endphp
<span class="km-popover relative inline-block align-baseline">
    <button
        type="button"
        data-popover-trigger
        aria-expanded="false"
        aria-label="Status data: {{ $statusLabel }}. Lihat keterangan"
        class="label-caps inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap !tracking-[0.04em] {{ $tone }}"
    >
        <x-status-mark :status="$status" />
        @if($label !== ''){{ $label }}@endif
    </button>
    <span
        role="dialog"
        data-popover-panel
        hidden
        class="animate-enter absolute z-50 mt-2 w-72 rounded-[var(--radius-float)] border border-line bg-white p-3.5 text-left text-small font-normal normal-case tracking-normal text-charcoal shadow-[var(--shadow-float)] {{ $alignClass }}"
    >
        <span class="font-ui block font-semibold text-charcoal">{{ $statusLabel }}</span>
        <span class="mt-1 block">{{ $explain }}</span>
        @if($note)
            <span class="mt-2 block text-ink-2">{{ $note }}</span>
        @endif
        @if(count($refs) > 0)
            <span class="mt-2 block border-t border-line pt-2">
                @foreach($refs as $s)
                    <span class="block text-ink-2">
                        Sumber:
                        @if(!empty($s['url']))
                            <a href="{{ $s['url'] }}" target="_blank" rel="noreferrer" class="text-teal-ink underline underline-offset-2">{{ $s['title'] }}</a>
                        @else
                            {{ $s['title'] }}
                        @endif, {{ $s['publisher'] }}. Diambil {{ \App\Support\Format::dateId($s['accessed']) }}.
                    </span>
                @endforeach
            </span>
        @endif
        <a href="{{ route('metodologi') }}" class="mt-2 block text-teal-ink underline underline-offset-2">Cara kami menyusun data</a>
    </span>
</span>
