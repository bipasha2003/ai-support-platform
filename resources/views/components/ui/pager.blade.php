@props(['paginator'])

@if ($paginator->hasPages())
    <nav class="flex justify-between gap-4" aria-label="{{ __('Pages') }}">
        <x-ui.button size="sm" wire:click="previousPage" :disabled="$paginator->onFirstPage()">{{ __('Previous') }}</x-ui.button>
        <x-ui.button size="sm" wire:click="nextPage" :disabled="! $paginator->hasMorePages()">{{ __('Next') }}</x-ui.button>
    </nav>
@endif
