{{-- A ticket as a numbered paper stub. The stub is yellow while the customer waits for the team. --}}
@props(['number', 'subject', 'waiting' => false, 'href' => null, 'status' => null])

<article {{ $attributes->class(['ticket', 'transition-colors hover:border-brand' => $href]) }}>
    <div class="ticket-stub" @if ($waiting) data-waiting @endif>
        <span class="sr-only">{{ __('Ticket') }}</span>
        {{ $number }}
    </div>
    <div class="flex min-w-0 flex-wrap items-center justify-between gap-x-6 gap-y-2 py-3.5 ps-5 pe-4">
        <div class="min-w-0 flex-1 basis-56">
            <h3 class="truncate text-lg font-semibold">
                @if ($href)
                    <a href="{{ $href }}" class="after:absolute after:inset-0" wire:navigate>{{ $subject }}</a>
                @else
                    {{ $subject }}
                @endif
            </h3>
            <div class="text-sm text-muted">{{ $slot }}</div>
        </div>
        {{ $status }}
    </div>
</article>
