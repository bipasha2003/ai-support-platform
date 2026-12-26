@props(['tone' => 'warn', 'icon' => 'exclamation-triangle'])

<div role="status" {{ $attributes->class([
    'flex items-start gap-3 rounded-[6px] px-3.5 py-3',
    match ($tone) {
        'good' => 'bg-good-soft text-good',
        'bad' => 'bg-bad-soft text-bad',
        'brand' => 'bg-brand-soft text-brand',
        default => 'bg-warn-soft text-warn',
    },
]) }}>
    <flux:icon :name="$icon" class="mt-px size-4.5 shrink-0" />
    <div class="min-w-0">{{ $slot }}</div>
</div>
