@props(['title', 'back' => null, 'backLabel' => null, 'actions' => null])

<header {{ $attributes->class('flex flex-wrap items-end justify-between gap-x-6 gap-y-4') }}>
    <div class="min-w-0 max-w-2xl">
        @if ($back)
            <a href="{{ $back }}" class="mb-2 inline-flex items-center gap-1 text-sm font-medium text-muted hover:text-brand" wire:navigate>
                <flux:icon name="chevron-left" variant="mini" class="size-4" />
                {{ $backLabel }}
            </a>
        @endif
        <x-ui.heading level="1" size="xl" class="break-words">{{ $title }}</x-ui.heading>
        @if ($slot->isNotEmpty())
            <div class="mt-1 text-muted">{{ $slot }}</div>
        @endif
    </div>
    @if ($actions)
        <div class="flex flex-wrap gap-3">{{ $actions }}</div>
    @endif
</header>
