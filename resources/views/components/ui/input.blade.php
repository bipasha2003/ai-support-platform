@props(['label' => null, 'name' => null, 'type' => 'text', 'hint' => null, 'viewable' => false])

@php
    $field = $name ?? ($attributes->wire('model')->value() ?: null);
    $id = $attributes->get('id') ?? 'field-'.Str::slug(str_replace(['.', '_'], '-', (string) $field));
@endphp

<x-ui.field :$id :$field :$label :$hint :class="$attributes->get('class')">
    <div class="relative" @if ($viewable) x-data="{ shown: false }" @endif>
        <input
            id="{{ $id }}"
            @if ($name) name="{{ $name }}" @endif
            type="{{ $type }}"
            @if ($viewable) x-bind:type="shown ? 'text' : 'password'" @endif
            @if ($field && $errors->has($field)) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($hint) aria-describedby="{{ $id }}-hint" @endif
            {{ $attributes->except(['class', 'id'])->class(['h-9 max-sm:h-11 w-full rounded-[5px] border border-field bg-surface px-2.5 text-base text-ink max-sm:text-[1rem] placeholder:text-muted/70 focus:border-brand focus:outline-2 focus:outline-offset-0 focus:outline-brand/25 aria-invalid:border-bad disabled:opacity-60', 'pe-12' => $viewable]) }}
        />

        @if ($viewable)
            <button type="button" class="absolute inset-y-0 end-0 grid w-10 cursor-pointer place-content-center text-muted hover:text-ink" x-on:click="shown = ! shown" x-bind:aria-label="shown ? '{{ __('Hide password') }}' : '{{ __('Show password') }}'">
                <flux:icon name="eye" class="size-4" x-show="! shown" />
                <flux:icon name="eye-slash" class="size-4" x-show="shown" x-cloak />
            </button>
        @endif
    </div>
</x-ui.field>
