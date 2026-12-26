<?php

use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Overview')] class extends Component {
    #[Computed]
    public function organization(): Organization
    {
        return app(CurrentOrganization::class)->get();
    }

    #[Computed]
    public function memberCount(): int
    {
        return Membership::query()->count();
    }

    #[Computed]
    public function invitationCount(): int
    {
        return Invitation::query()->unaccepted()->where('expires_at', '>', now())->count();
    }
}; ?>

<section class="space-y-6">
    <flux:heading size="xl" level="1">{{ $this->organization->name }}</flux:heading>

    <flux:card class="max-w-md space-y-4">
        <div>
            <flux:heading>{{ __('Team') }}</flux:heading>
            <flux:text>
                {{ trans_choice(':count member|:count members', $this->memberCount) }}@if ($this->invitationCount > 0), {{ trans_choice(':count open invitation|:count open invitations', $this->invitationCount) }}@endif
            </flux:text>
        </div>

        <flux:button :href="route('team.index')" wire:navigate>{{ __('View team') }}</flux:button>
    </flux:card>
</section>
