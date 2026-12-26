{{-- One line of a ticket list. The orange dot means the customer is waiting for the team. --}}
@props(['number', 'subject', 'href', 'waiting' => false, 'status' => null])

<li {{ $attributes->class('relative flex items-start gap-3 px-2 py-3 hover:bg-subtle') }}>
    <span @class(['mt-[7px] size-2 shrink-0 rounded-full', 'bg-waiting' => $waiting]) @if (! $waiting) aria-hidden="true" @endif>
        @if ($waiting) <span class="sr-only">{{ __('Waiting for the team') }}</span> @endif
    </span>
    <div class="flex min-w-0 flex-1 flex-col gap-x-6 gap-y-1 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <a href="{{ $href }}" @class(['block truncate after:absolute after:inset-0', 'font-semibold' => $waiting, 'font-medium' => ! $waiting]) wire:navigate>{{ $subject }}</a>
            <p class="truncate text-sm text-muted"><span class="tabular-nums">#{{ $number }}</span> {{ $slot }}</p>
        </div>
        @if ($status) <div class="flex shrink-0 flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted sm:justify-end">{{ $status }}</div> @endif
    </div>
</li>
