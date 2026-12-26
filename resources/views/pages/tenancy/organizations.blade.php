<x-layouts::app :title="__('Your companies')">
    <section class="max-w-lg space-y-8">
        <x-ui.page-header :title="__('Your companies')" />

        <ul class="grid gap-3">
            @foreach ($organizations as $organization)
                <li class="relative flex items-center gap-4 rounded-md border border-line bg-surface p-4 hover:border-brand">
                    <x-ui.avatar :name="$organization->name" />
                    <a href="{{ route('organizations.show', $organization) }}" class="min-w-0 flex-1 truncate text-lg font-semibold after:absolute after:inset-0" wire:navigate>{{ $organization->name }}</a>
                    <flux:icon name="chevron-right" class="size-5 text-muted" />
                </li>
            @endforeach
        </ul>

        <x-ui.button :href="route('organizations.create')" wire:navigate>{{ __('Create another company') }}</x-ui.button>
    </section>
</x-layouts::app>
