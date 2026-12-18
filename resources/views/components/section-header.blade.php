@props(['id' => null, 'number' => null, 'label' => '', 'title' => '', 'lead' => null])
<div @if($id) id="{{ $id }}" @endif class="border-t-2 border-navy pt-3">
    <p class="label-caps flex items-baseline gap-2.5 text-ink-2">
        @if($number)
            <span class="num text-[13px] text-gray">{{ $number }}</span>
        @endif
        <span>{{ $label }}</span>
    </p>
    <h2 class="mt-2 text-h2-sm md:text-h2">{{ $title }}</h2>
    @if($lead)
        <p class="measure mt-2 text-ink-2">{{ $lead }}</p>
    @endif
</div>
