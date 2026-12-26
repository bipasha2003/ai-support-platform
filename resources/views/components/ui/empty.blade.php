@props(['title'])

<div {{ $attributes->class('rounded-md border-2 border-dashed border-line px-6 py-12 text-center') }}>
    <x-ui.heading size="lg">{{ $title }}</x-ui.heading>
    <div class="mx-auto mt-1 max-w-md text-muted">{{ $slot }}</div>
    @isset($action)
        <div class="mt-5">{{ $action }}</div>
    @endisset
</div>
