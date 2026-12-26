<x-layouts::auth :title="__('Invitation unavailable')">
    <x-auth-header
        :title="__('Invitation unavailable')"
        :description="__('This link has expired, was cancelled or was already used. Ask your team admin for a new one.')"
    />

    <x-ui.button :href="route('home')" class="w-full">{{ __('Go to the home page') }}</x-ui.button>
</x-layouts::auth>
