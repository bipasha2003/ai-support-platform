<?php

use App\Modules\Integrations\Enums\ApiAbility;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component {
    #[Validate('required|string|max:60')]
    public string $name = '';

    #[Validate('required|in:read,write')]
    public string $access = 'read';

    #[Validate('required|in:0,30,90,365')]
    public int $days = 90;

    /**
     * Protected, so Livewire forgets it after this one answer. The database keeps just a hash.
     */
    protected ?string $newToken = null;

    #[Computed]
    public function organization(): Organization
    {
        return app(CurrentOrganization::class)->get();
    }

    /** @return Collection<int, \Laravel\Sanctum\PersonalAccessToken> */
    #[Computed]
    public function tokens(): Collection
    {
        return $this->organization->tokens()->latest('id')->get();
    }

    public function create(): void
    {
        $this->authorize('manageIntegrations', $this->organization);
        $this->validate();

        $abilities = $this->access === 'write' ? [ApiAbility::ReadTickets->value, ApiAbility::WriteTickets->value] : [ApiAbility::ReadTickets->value];
        $token = $this->organization->createToken($this->name, $abilities, $this->days > 0 ? now()->addDays($this->days) : null);

        $this->reset();
        $this->newToken = $token->plainTextToken;
        unset($this->tokens);
    }

    public function revoke(int $id): void
    {
        $this->authorize('manageIntegrations', $this->organization);

        $this->organization->tokens()->whereKey($id)->delete();
        unset($this->tokens);
    }
}; ?>

<section class="space-y-4" aria-labelledby="tokens-title">
    <div>
        <x-ui.heading id="tokens-title" size="lg">{{ __('API tokens') }}</x-ui.heading>
        <x-ui.text>{{ __('A token lets a program read or change every ticket of this company. Keep it as safe as a password.') }}</x-ui.text>
    </div>

    @if ($this->newToken)
        <x-ui.notice tone="brand" icon="key">
            <p class="font-medium">{{ __('Copy your token now. It is not shown again.') }}</p>
            <div class="mt-2 flex flex-wrap items-center gap-2" x-data="{ copied: false }">
                <code class="rounded-[4px] border border-line bg-surface px-2 py-1 text-sm break-all text-ink" x-ref="token">{{ $this->newToken }}</code>
                <x-ui.button size="sm" x-on:click="navigator.clipboard.writeText($refs.token.textContent).then(() => copied = true)">
                    <span x-text="copied ? '{{ __('Copied') }}' : '{{ __('Copy') }}'">{{ __('Copy') }}</span>
                </x-ui.button>
            </div>
        </x-ui.notice>
    @endif

    <form wire:submit="create" class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_11rem_9rem_auto] sm:items-start">
        <x-ui.input wire:model="name" id="token-name" :label="__('Name')" :placeholder="__('Website contact form')" required maxlength="60" />
        <x-ui.select wire:model="access" :label="__('Access')">
            <option value="read">{{ __('Read tickets') }}</option>
            <option value="write">{{ __('Read and change') }}</option>
        </x-ui.select>
        <x-ui.select wire:model="days" :label="__('Expires')">
            <option value="30">{{ __('In 30 days') }}</option>
            <option value="90">{{ __('In 90 days') }}</option>
            <option value="365">{{ __('In a year') }}</option>
            <option value="0">{{ __('Never') }}</option>
        </x-ui.select>
        <x-ui.button type="submit" class="sm:mt-6.5">{{ __('Create token') }}</x-ui.button>
    </form>

    @if ($this->tokens->isNotEmpty())
        <ul class="divide-y divide-line border-y border-line">
            @foreach ($this->tokens as $token)
                <li wire:key="token-{{ $token->id }}" class="flex items-center gap-4 px-2 py-2.5">
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">{{ $token->name }}</p>
                        <p class="text-sm text-muted">
                            {{ in_array(ApiAbility::WriteTickets->value, $token->abilities, true) ? __('Read and change') : __('Read tickets') }},
                            {{ $token->last_used_at ? __('used :when', ['when' => $token->last_used_at->diffForHumans()]) : __('never used') }}@if ($token->expires_at), {{ $token->expires_at->isPast() ? __('expired') : __('expires :when', ['when' => $token->expires_at->isoFormat('D MMM YYYY')]) }}@endif
                        </p>
                    </div>
                    <x-ui.button size="sm" variant="quiet" wire:click="revoke({{ $token->id }})" :wire:confirm="__('Delete this token? Programs that use it stop working right away.')">{{ __('Delete') }}</x-ui.button>
                </li>
            @endforeach
        </ul>
    @endif
</section>
