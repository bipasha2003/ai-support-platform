@props(['id', 'field' => null, 'label' => null, 'hint' => null])

<div {{ $attributes->class('grid gap-1.5') }}>
    @if ($label)
        <label for="{{ $id }}" class="font-medium">{{ $label }}</label>
    @endif

    @if ($hint)
        <p id="{{ $id }}-hint" class="text-sm text-muted">{{ $hint }}</p>
    @endif

    {{ $slot }}

    @if ($field)
        @error($field)
            <p id="{{ $id }}-error" class="flex items-start gap-1.5 text-sm font-medium text-bad" role="alert">
                <flux:icon name="exclamation-circle" variant="mini" class="mt-px size-4 shrink-0" />
                {{ $message }}
            </p>
        @enderror
    @endif
</div>
