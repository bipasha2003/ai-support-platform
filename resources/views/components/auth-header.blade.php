@props(['title', 'description'])

<div>
    <x-ui.heading level="1" size="xl">{{ $title }}</x-ui.heading>
    <x-ui.text class="mt-1">{{ $description }}</x-ui.text>
</div>
