@props(['level' => 2, 'size' => 'md'])

@php($tag = 'h'.(int) $level)

<{{ $tag }} {{ $attributes->class([
    'font-semibold text-ink',
    match ($size) {
        'xl' => 'text-xl tracking-[-0.01em]',
        'lg' => 'text-lg',
        default => 'text-base',
    },
]) }}>{{ $slot }}</{{ $tag }}>
