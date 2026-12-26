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
        {{ $attributes->class('h-16 text-center font-sign text-4xl! font-semibold tracking-[0.35em] tabular-nums placeholder:text-line! w-full rounded-md border border-line bg-surface px-3 text-base text-ink placeholder:text-muted/70 focus:border-brand focus:outline-3 focus:outline-offset-0 focus:outline-brand/30 aria-invalid:border-bad disabled:opacity-60') }}
    />
</x-ui.field>
