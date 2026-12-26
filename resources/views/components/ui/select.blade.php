@props(['label' => null, 'hint' => null])

@php
    $field = $attributes->wire('model')->value() ?: null;
    $id = $attributes->get('id') ?? 'field-'.Str::slug(str_replace(['.', '_'], '-', (string) $field));
@endphp

<x-ui.field :$id :$field :$label :$hint :class="$attributes->get('class')">
    <div class="relative">
        <select id="{{ $id }}" {{ $attributes->except(['class', 'id'])->class('h-11 appearance-none pe-10 w-full rounded-md border border-line bg-surface px-3 text-base text-ink placeholder:text-muted/70 focus:border-brand focus:outline-3 focus:outline-offset-0 focus:outline-brand/30 aria-invalid:border-bad disabled:opacity-60') }}>
            {{ $slot }}
        </select>
        <flux:icon name="chevron-down" variant="mini" class="pointer-events-none absolute end-3 top-3 size-5 text-muted" />
    </div>
</x-ui.field>
