@props(['variant' => 'secondary', 'size' => 'md', 'href' => null, 'type' => 'button', 'icon' => null])

@php
    $classes = [
        'inline-flex items-center justify-center gap-1.5 rounded-[5px] font-medium whitespace-nowrap',
        'cursor-pointer disabled:cursor-not-allowed disabled:opacity-55',
        // Taller on phones, so buttons are easy to tap.
        $size === 'sm' ? 'min-h-8 px-2.5 text-sm max-sm:min-h-10' : 'min-h-9 px-3.5 text-base max-sm:min-h-11',
        match ($variant) {
            'primary' => 'bg-brand text-on-brand hover:bg-brand-strong',
            'danger' => 'border border-bad text-bad hover:bg-bad-soft',
            'quiet' => 'text-ink hover:bg-subtle',
            default => 'border border-field bg-surface text-ink hover:bg-subtle',
        },
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon) <flux:icon :name="$icon" variant="mini" class="size-4" /> @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }} @if ($attributes->whereStartsWith('wire:click')->isNotEmpty() || $type === 'submit') wire:loading.attr="disabled" @endif>
        @if ($icon) <flux:icon :name="$icon" variant="mini" class="size-4" /> @endif
        {{ $slot }}
    </button>
@endif
