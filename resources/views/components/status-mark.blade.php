@props(['status' => 'estimated'])
@if($status === 'unavailable')
    <span aria-hidden="true" class="leading-none">—</span>
@else
    @php
        $shape = match($status) {
            'verified' => 'bg-teal',
            'demo' => 'border-[1.5px] border-dashed border-demo-ink',
            default => 'border-[1.5px] border-navy',
        };
    @endphp
    <i aria-hidden="true" class="inline-block size-2 shrink-0 {{ $shape }}"></i>
@endif
