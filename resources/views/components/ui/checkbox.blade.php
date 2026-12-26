@props(['label', 'name' => null])

<label class="flex min-h-6 cursor-pointer items-center gap-2.5">
    <input type="checkbox" @if ($name) name="{{ $name }}" @endif {{ $attributes->class('size-4 rounded accent-brand') }} />
    <span>{{ $label }}</span>
</label>
