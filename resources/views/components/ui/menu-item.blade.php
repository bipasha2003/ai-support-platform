@props(['href' => null, 'type' => 'button', 'danger' => false])

@php($classes = ['flex min-h-10 w-full cursor-pointer items-center gap-2 rounded px-3 text-start', $danger ? 'text-bad hover:bg-bad-soft' : 'hover:bg-brand-soft'])

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
