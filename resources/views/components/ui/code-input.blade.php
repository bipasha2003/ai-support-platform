{{-- One field instead of six boxes, so pasting and phone autofill work everywhere. --}}
@props(['label' => __('6-digit code'), 'name' => null])

@php
    $field = $name ?? ($attributes->wire('model')->value() ?: null);
    $id = 'field-'.$field;
@endphp

<x-ui.field :$id :$field :$label>
    <input
        id="{{ $id }}"
        @if ($name) name="{{ $name }}" @endif
        type="text"
        inputmode="numeric"
        autocomplete="one-time-code"
        maxlength="6"
        placeholder="000000"
        @if ($field && $errors->has($field)) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->class('h-12 max-w-52 text-2xl! font-medium tracking-[0.3em] tabular-nums placeholder:text-field! w-full rounded-[5px] border border-field bg-surface px-2.5 text-base text-ink max-sm:text-[1rem] placeholder:text-muted/70 focus:border-brand focus:outline-2 focus:outline-offset-0 focus:outline-brand/25 aria-invalid:border-bad disabled:opacity-60') }}
    />
</x-ui.field>
