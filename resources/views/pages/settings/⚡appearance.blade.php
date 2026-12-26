<?php

use Livewire\Component;
use Livewire\Attributes\Title;

new #[Title('Appearance settings')] class extends Component {
    //
}; ?>

<section class="w-full">
    <x-pages::settings.layout :heading="__('Appearance')" :subheading="__('Choose how the app looks on this device.')">
        <fieldset x-data class="grid gap-2">
            <legend class="sr-only">{{ __('Theme') }}</legend>
            @foreach (['light' => __('Light'), 'dark' => __('Dark'), 'system' => __('Same as my device')] as $value => $label)
                <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-md border border-line bg-surface px-4 has-checked:border-brand has-checked:bg-brand-soft">
                    <input type="radio" name="theme" value="{{ $value }}" x-model="$flux.appearance" class="size-5 accent-brand" />
                    {{ $label }}
                </label>
            @endforeach
        </fieldset>
    </x-pages::settings.layout>
</section>
