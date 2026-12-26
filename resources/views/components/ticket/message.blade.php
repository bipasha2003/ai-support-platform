@props(['author', 'agent' => false, 'mine' => false, 'at' => null])

<article {{ $attributes->class([
    'max-w-[92%] rounded-md px-4 py-3',
    $mine ? 'ms-auto bg-brand-soft' : 'me-auto border border-line bg-surface',
]) }}>
    <header class="mb-1 flex flex-wrap items-baseline gap-x-3 text-sm">
        <span class="font-semibold">{{ $author }}</span>
        <span class="text-muted">
            {{ $agent ? __('Support') : __('Customer') }}@if ($at), <time datetime="{{ $at->toIso8601String() }}" title="{{ $at->isoFormat('LLL') }}">{{ $at->diffForHumans() }}</time>@endif
        </span>
    </header>
    <div class="leading-relaxed break-words whitespace-pre-wrap">{{ $slot }}</div>
</article>
