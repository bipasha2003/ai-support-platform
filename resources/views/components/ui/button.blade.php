@props(['variant' => 'secondary', 'size' => 'md', 'href' => null, 'type' => 'button', 'icon' => null])

@php
    $classes = [
        'inline-flex items-center justify-center gap-2 rounded-md font-medium whitespace-nowrap transition-colors',
        'disabled:cursor-not-allowed disabled:opacity-60 cursor-pointer',
        $size === 'sm' ? 'min-h-9 px-3 text-sm' : 'min-h-11 px-4 text-base',
        match ($variant) {
            'primary' => 'bg-brand text-on-brand hover:bg-brand-strong',
            'danger' => 'bg-bad text-surface hover:opacity-90',
            'quiet' => 'text-ink hover:bg-brand-soft',
            'stub' => 'bg-stub text-on-stub hover:brightness-95',
            default => 'border border-line bg-surface text-ink hover:border-brand hover:text-brand',
        },
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon) <flux:icon :name="$icon" class="size-5" /> @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }} @if ($attributes->whereStartsWith('wire:click')->isNotEmpty() || $type === 'submit') wire:loading.attr="disabled" @endif>
        @if ($icon) <flux:icon :name="$icon" class="size-5" /> @endif
        {{ $slot }}
    </button>
@endif
