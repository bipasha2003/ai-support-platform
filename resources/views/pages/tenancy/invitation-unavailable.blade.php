<x-layouts::auth :title="__('Invitation unavailable')">
    <x-auth-header
        :title="__('Invitation unavailable')"
        :description="__('This link has expired, was cancelled or was already used. Ask your team admin for a new one.')"
    />

    <flux:button :href="route('home')" class="w-full">{{ __('Go to the home page') }}</flux:button>
</x-layouts::auth>
