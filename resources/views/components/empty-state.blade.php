@props(['title'])
<div class="border-y border-line py-10">
    <h3 class="text-h3 font-semibold">{{ $title }}</h3>
    <div class="measure mt-2 text-ink-2">{{ $slot }}</div>
    @isset($actions)
        <div class="mt-5 flex flex-wrap gap-3">{{ $actions }}</div>
    @endisset
</div>
