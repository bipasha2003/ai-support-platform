@props(['name'])

<span aria-hidden="true" {{ $attributes->class('grid size-9 shrink-0 place-content-center rounded-full bg-brand-soft text-sm font-semibold text-brand') }}>{{ Str::upper(Str::substr(Str::initials($name), 0, 2)) }}</span>
