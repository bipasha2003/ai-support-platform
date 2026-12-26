@props(['href' => null, 'type' => 'button', 'danger' => false])

@php($classes = ['flex min-h-8 max-sm:min-h-11 w-full cursor-pointer items-center gap-2 rounded-[4px] px-2.5 text-start', $danger ? 'text-bad hover:bg-bad-soft' : 'hover:bg-subtle'])

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
