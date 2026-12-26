@props(['name', 'staff' => false])

<span aria-hidden="true" {{ $attributes->class([
    'grid size-8 shrink-0 place-content-center rounded-full text-xs font-semibold',
    $staff ? 'bg-brand-soft text-brand' : 'bg-subtle text-muted',
]) }}>{{ Str::upper(Str::substr(Str::initials($name), 0, 2)) }}</span>
