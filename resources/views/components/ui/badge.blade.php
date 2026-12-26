@props(['tone' => 'neutral'])

<span {{ $attributes->class([
    'inline-flex min-h-6 items-center rounded px-2 text-sm font-medium whitespace-nowrap',
    match ($tone) {
        'brand' => 'bg-brand-soft text-brand',
        'good' => 'bg-good-soft text-good',
        'warn' => 'bg-warn-soft text-warn',
        'bad' => 'bg-bad-soft text-bad',
        'stub' => 'bg-stub text-on-stub',
        default => 'border border-line text-muted',
    },
]) }}>{{ $slot }}</span>
