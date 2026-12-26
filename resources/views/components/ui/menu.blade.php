@props(['label', 'align' => 'start', 'up' => false])

<div {{ $attributes->class('relative inline-block') }} x-data="{ open: false }" x-on:keydown.escape.stop="open = false; $refs.trigger.querySelector('button').focus()" x-on:click.outside="open = false">
    <div x-ref="trigger" x-on:click="open = ! open">{{ $trigger }}</div>

    <div
        x-show="open"
        x-cloak
        x-on:click="open = false"
        role="group"
        aria-label="{{ $label }}"
        @class([
            'absolute z-30 min-w-52 rounded-[6px] border border-line bg-surface p-1 text-ink shadow-[0_4px_16px_rgb(0_0_0/0.10)]',
            $align === 'end' ? 'end-0' : 'start-0',
            $up ? 'bottom-full mb-2' : 'top-full mt-1',
        ])
    >
        {{ $slot }}
    </div>
</div>
