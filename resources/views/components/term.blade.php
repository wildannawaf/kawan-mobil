@props(['id', 'align' => 'start'])
@php
    $entry = app(\App\Services\CatalogService::class)->getGlossaryEntry($id);
    $alignClass = $align === 'start' ? 'left-0' : 'right-0';
@endphp
@if(!$entry)
    {{ $slot }}
@else
    <span class="km-popover relative inline-block align-baseline">
        <button
            type="button"
            data-popover-trigger
            aria-expanded="false"
            aria-label="Arti istilah {{ $entry['term'] }}"
            class="cursor-help border-b border-dotted border-charcoal font-[inherit] leading-[inherit] text-inherit"
        >{{ $slot->isNotEmpty() ? $slot : $entry['term'] }}</button>
        <span
            role="dialog"
            data-popover-panel
            hidden
            class="animate-enter absolute z-50 mt-2 w-72 rounded-[var(--radius-float)] border border-line bg-white p-3.5 text-left text-small font-normal normal-case tracking-normal text-charcoal shadow-[var(--shadow-float)] {{ $alignClass }}"
        >
            <span class="font-ui block font-semibold text-charcoal">{{ $entry['term'] }}</span>
            <span class="mt-1 block">{{ $entry['definition'] }}</span>
        </span>
    </span>
@endif
