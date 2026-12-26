{{-- Plain words with a coloured dot. Only problems get a filled background. --}}
@props(['tone' => 'neutral'])

<span {{ $attributes->class([
    'inline-flex items-center gap-1.5 text-sm whitespace-nowrap',
    match ($tone) {
        'bad' => 'rounded-[4px] bg-bad-soft px-1.5 py-0.5 font-medium text-bad',
        default => 'text-muted',
    },
]) }}>
    @if ($tone !== 'bad')
        <span aria-hidden="true" @class(['size-2 shrink-0 rounded-full', match ($tone) {
            'waiting', 'warn' => 'bg-waiting',
            'brand' => 'bg-brand',
            'good' => 'bg-good',
            default => 'border border-field',
        }])></span>
    @endif
    {{ $slot }}
</span>
