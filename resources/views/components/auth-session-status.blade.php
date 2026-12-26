@props(['status'])

@if ($status)
    <x-ui.notice tone="good" icon="check-circle" {{ $attributes }}>{{ $status }}</x-ui.notice>
@endif
