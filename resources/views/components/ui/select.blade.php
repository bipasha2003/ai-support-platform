@props(['label' => null, 'hint' => null])

@php
    $field = $attributes->wire('model')->value() ?: null;
    $id = $attributes->get('id') ?? 'field-'.Str::slug(str_replace(['.', '_'], '-', (string) $field));
@endphp

<x-ui.field :$id :$field :$label :$hint :class="$attributes->get('class')">
    <div class="relative">
        <select id="{{ $id }}" {{ $attributes->except(['class', 'id'])->class('h-9 max-sm:h-11 appearance-none pe-9 w-full rounded-[5px] border border-field bg-surface px-2.5 text-base text-ink max-sm:text-[1rem] placeholder:text-muted/70 focus:border-brand focus:outline-2 focus:outline-offset-0 focus:outline-brand/25 aria-invalid:border-bad disabled:opacity-60') }}>
            {{ $slot }}
        </select>
        <flux:icon name="chevron-down" variant="mini" class="pointer-events-none absolute end-2.5 inset-y-0 my-auto size-4 text-muted" />
    </div>
</x-ui.field>
