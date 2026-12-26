@props(['author', 'agent' => false, 'at' => null])

<article {{ $attributes->class('flex gap-3 py-4') }}>
    <x-ui.avatar :name="$author" :staff="$agent" />
    <div class="min-w-0 flex-1">
        <header class="flex flex-wrap items-baseline gap-x-2">
            <span class="font-semibold">{{ $author }}</span>
            <span class="text-sm text-muted">{{ $agent ? __('Support') : __('Customer') }}@if ($at), <time datetime="{{ $at->toIso8601String() }}" title="{{ $at->isoFormat('LLL') }}">{{ $at->diffForHumans() }}</time>@endif</span>
        </header>
        <div class="mt-1 max-w-[70ch] leading-relaxed break-words whitespace-pre-wrap">{{ $slot }}</div>
    </div>
</article>
