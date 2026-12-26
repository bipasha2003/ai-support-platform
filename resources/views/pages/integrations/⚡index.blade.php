<?php

use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('API and webhooks')] class extends Component {
    public function mount(): void
    {
        $this->authorize('manageIntegrations', $this->organization);
    }

    #[Computed]
    public function organization(): Organization
    {
        return app(CurrentOrganization::class)->get();
    }
}; ?>

<section class="max-w-3xl space-y-10">
    <x-ui.page-header :title="__('API and webhooks')">{{ __('Connect your own website or tools to your tickets.') }}</x-ui.page-header>

    <livewire:pages::integrations.tokens />
    <livewire:pages::integrations.webhooks />
</section>
