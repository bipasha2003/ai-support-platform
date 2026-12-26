@props(['label' => null, 'hint' => null, 'rows' => 5])

@php
    $field = $attributes->wire('model')->value() ?: null;
    $id = $attributes->get('id') ?? 'field-'.Str::slug(str_replace(['.', '_'], '-', (string) $field));
@endphp

<x-ui.field :$id :$field :$label :$hint>
    <textarea
        id="{{ $id }}"
        rows="{{ $rows }}"
        @if ($field && $errors->has($field)) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($hint) aria-describedby="{{ $id }}-hint" @endif
        {{ $attributes->except('id')->class('py-2 leading-relaxed w-full rounded-[5px] border border-field bg-surface px-2.5 text-base text-ink max-sm:text-[1rem] placeholder:text-muted/70 focus:border-brand focus:outline-2 focus:outline-offset-0 focus:outline-brand/25 aria-invalid:border-bad disabled:opacity-60') }}
    ></textarea>
</x-ui.field>
