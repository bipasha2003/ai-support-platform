@props(['title', 'back' => null, 'backLabel' => null, 'actions' => null])

<header {{ $attributes->class('flex flex-wrap items-center justify-between gap-x-6 gap-y-3') }}>
    <div class="min-w-0 max-w-2xl">
        @if ($back)
            <a href="{{ $back }}" class="mb-1.5 inline-flex items-center gap-1 text-sm text-muted hover:text-ink hover:underline" wire:navigate>
                <flux:icon name="chevron-left" variant="micro" class="size-3.5" />
                {{ $backLabel }}
            </a>
        @endif
        <x-ui.heading level="1" size="xl" class="break-words">{{ $title }}</x-ui.heading>
        @if ($slot->isNotEmpty())
            <div class="mt-0.5 text-muted">{{ $slot }}</div>
        @endif
    </div>
    @if ($actions)
        <div class="flex flex-wrap gap-2">{{ $actions }}</div>
    @endif
</header>
