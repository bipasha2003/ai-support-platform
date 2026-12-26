@props(['level' => 2, 'size' => 'md'])

@php($tag = 'h'.(int) $level)

<{{ $tag }} {{ $attributes->class([
    'text-ink text-balance',
    match ($size) {
        'xl' => 'font-sign text-4xl leading-tight font-semibold',
        'lg' => 'font-sign text-2xl leading-tight font-semibold',
        default => 'text-base font-semibold',
    },
]) }}>{{ $slot }}</{{ $tag }}>
