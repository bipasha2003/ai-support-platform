<x-layouts::app :title="__('Your companies')">
    <section class="max-w-lg space-y-6">
        <flux:heading size="xl" level="1">{{ __('Your companies') }}</flux:heading>

        <div class="flex flex-col gap-3">
            @foreach ($organizations as $organization)
                <flux:button :href="route('organizations.show', $organization)" wire:navigate icon:trailing="chevron-right" class="w-full justify-between!">
                    {{ $organization->name }}
                </flux:button>
            @endforeach
        </div>

        <flux:link :href="route('organizations.create')" wire:navigate>{{ __('Create another company') }}</flux:link>
    </section>
</x-layouts::app>
