<?php

use App\Modules\Tenancy\Actions\CreateOrganization;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Title('Create your company')] class extends Component {
    #[Validate('required|string|max:100')]
    public string $name = '';

    public function create(CreateOrganization $create): void
    {
        $this->validate();

        $organization = $create->handle(Auth::user(), $this->name);

        $this->redirectRoute('organizations.show', $organization, navigate: true);
    }
}; ?>

<section class="max-w-lg space-y-6">
    <div>
        <flux:heading size="xl" level="1">{{ __('Create your company') }}</flux:heading>
        <flux:subheading>{{ __('Your tickets, help articles and team are kept separate from every other company.') }}</flux:subheading>
    </div>

    <form wire:submit="create" class="space-y-6">
        <flux:input wire:model="name" :label="__('Company name')" required autofocus maxlength="100" />

        <flux:button variant="primary" type="submit">{{ __('Create company') }}</flux:button>
    </form>

    <flux:text>{{ __('Joining an existing company? Open the link in your invitation email instead.') }}</flux:text>
</section>
