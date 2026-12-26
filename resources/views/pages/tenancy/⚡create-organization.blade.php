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

<section class="max-w-lg space-y-5">
    <x-ui.page-header :title="__('Create your company')">{{ __('Your tickets, help articles and team stay separate from every other company.') }}</x-ui.page-header>

    <form wire:submit="create" class="space-y-4">
        <x-ui.input wire:model="name" :label="__('Company name')" :hint="__('Customers see this on your help page.')" required autofocus maxlength="100" />
        <x-ui.button variant="primary" type="submit">{{ __('Create company') }}</x-ui.button>
    </form>

    <x-ui.text>{{ __('Joining an existing company? Open the link in your invitation email instead.') }}</x-ui.text>
</section>
