@props(['tone' => 'warn', 'icon' => 'exclamation-triangle'])

<div role="status" {{ $attributes->class([
    'flex items-start gap-3 rounded-md p-4',
    match ($tone) {
        'good' => 'bg-good-soft text-good',
        'bad' => 'bg-bad-soft text-bad',
        'brand' => 'bg-brand-soft text-brand',
        default => 'bg-warn-soft text-warn',
    },
]) }}>
    <flux:icon :name="$icon" class="size-5 shrink-0" />
    <div class="min-w-0 font-medium">{{ $slot }}</div>
</div>
