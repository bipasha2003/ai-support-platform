@props(['title'])

<div {{ $attributes->class('border-y border-line py-12 text-center') }}>
    <x-ui.heading>{{ $title }}</x-ui.heading>
    <div class="mx-auto mt-0.5 max-w-md text-muted">{{ $slot }}</div>
    @isset($action)
        <div class="mt-4">{{ $action }}</div>
    @endisset
</div>
