<?php

use App\Modules\Integrations\Actions\QueueWebhook;
use App\Modules\Integrations\Enums\DeliveryStatus;
use App\Modules\Integrations\Enums\WebhookEvent;
use App\Modules\Integrations\Exceptions\UnsafeWebhookUrl;
use App\Modules\Integrations\Jobs\DeliverWebhook;
use App\Modules\Integrations\Models\WebhookDelivery;
use App\Modules\Integrations\Models\WebhookEndpoint;
use App\Modules\Integrations\Support\PublicAddress;
use App\Modules\Integrations\Support\WebhookSignature;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    private const int MAX_ENDPOINTS = 5;

    public string $url = '';

    /** @var list<string> */
    public array $events = ['ticket.created', 'ticket.status_changed', 'message.created'];

    /** Protected, so Livewire forgets it after this one answer. */
    protected ?string $newSecret = null;

    #[Computed]
    public function organization(): Organization
    {
        return app(CurrentOrganization::class)->get();
    }

    /** @return Collection<int, WebhookEndpoint> */
    #[Computed]
    public function endpoints(): Collection
    {
        return WebhookEndpoint::query()
            ->with(['deliveries' => fn ($query) => $query->latest('id')->limit(5)])
            ->oldest('id')
            ->get();
    }

    #[Computed]
    public function isSending(): bool
    {
        return WebhookDelivery::query()->where('status', DeliveryStatus::Pending)->where('attempts', 0)->exists();
    }

    public function add(PublicAddress $address): void
    {
        $this->authorize('manageIntegrations', $this->organization);

        $this->validate([
            'url' => 'required|string|url:https|max:500',
            'events' => 'required|array|min:1',
            'events.*' => [Rule::enum(WebhookEvent::class)],
        ]);

        if (WebhookEndpoint::query()->count() >= self::MAX_ENDPOINTS) {
            $this->addError('url', __('A company can have :count webhooks. Delete one first.', ['count' => self::MAX_ENDPOINTS]));

            return;
        }

        try {
            $address->resolve($this->url);
        } catch (UnsafeWebhookUrl $unsafe) {
            $this->addError('url', $unsafe->getMessage());

            return;
        }

        $endpoint = WebhookEndpoint::query()->create([
            'url' => $this->url,
            'secret' => WebhookSignature::newSecret(),
            'events' => array_values(array_unique($this->events)),
        ]);

        $this->reset();
        $this->newSecret = $endpoint->secret;
        unset($this->endpoints);
    }

    public function test(int $id, QueueWebhook $queue): void
    {
        $this->authorize('manageIntegrations', $this->organization);

        $queue->send(WebhookEndpoint::query()->findOrFail($id), 'test', ['message' => __('Your webhook works.')]);
        unset($this->endpoints, $this->isSending);
    }

    public function resend(int $deliveryId): void
    {
        $this->authorize('manageIntegrations', $this->organization);

        $changed = WebhookDelivery::query()
            ->whereKey($deliveryId)
            ->where('status', DeliveryStatus::Failed)
            ->update(['status' => DeliveryStatus::Pending, 'attempts' => 0, 'error' => null]);

        if ($changed === 1) {
            DeliverWebhook::dispatch($deliveryId);
        }

        unset($this->endpoints, $this->isSending);
    }

    public function turnOn(int $id): void
    {
        $this->authorize('manageIntegrations', $this->organization);

        WebhookEndpoint::query()->findOrFail($id)->update(['disabled_at' => null, 'failures_in_a_row' => 0]);
        Flux::toast(variant: 'success', text: __('Webhook turned on.'));
        unset($this->endpoints);
    }

    public function delete(int $id): void
    {
        $this->authorize('manageIntegrations', $this->organization);

        WebhookEndpoint::query()->findOrFail($id)->delete();
        unset($this->endpoints);
    }
}; ?>

<section class="space-y-4" aria-labelledby="webhooks-title" @if ($this->isSending) wire:poll.2s @endif>
    <div>
        <x-ui.heading id="webhooks-title" size="lg">{{ __('Webhooks') }}</x-ui.heading>
        <x-ui.text>{{ __('We send a signed message to your server when something happens.') }}</x-ui.text>
    </div>

    @if ($this->newSecret)
        <x-ui.notice tone="brand" icon="key">
            <p class="font-medium">{{ __('Copy the signing secret now. It is not shown again.') }}</p>
            <p>{{ __('Your server uses it to check that a message really came from us.') }}</p>
            <div class="mt-2 flex flex-wrap items-center gap-2" x-data="{ copied: false }">
                <code class="rounded-[4px] border border-line bg-surface px-2 py-1 text-sm break-all text-ink" x-ref="secret">{{ $this->newSecret }}</code>
                <x-ui.button size="sm" x-on:click="navigator.clipboard.writeText($refs.secret.textContent).then(() => copied = true)">
                    <span x-text="copied ? '{{ __('Copied') }}' : '{{ __('Copy') }}'">{{ __('Copy') }}</span>
                </x-ui.button>
            </div>
        </x-ui.notice>
    @endif

    <form wire:submit="add" class="space-y-3">
        <x-ui.input wire:model="url" :label="__('Address')" type="url" placeholder="https://example.com/webhooks/nextup" required maxlength="500" />
        <fieldset class="flex flex-wrap gap-x-6 gap-y-2">
            <legend class="mb-1 font-medium">{{ __('Send a message when') }}</legend>
            @foreach (WebhookEvent::cases() as $event)
                <x-ui.checkbox wire:model="events" value="{{ $event->value }}" :label="$event->label()" />
            @endforeach
        </fieldset>
        @error('events') <p class="text-sm font-medium text-bad" role="alert">{{ $message }}</p> @enderror
        <x-ui.button type="submit">{{ __('Add webhook') }}</x-ui.button>
    </form>

    @foreach ($this->endpoints as $endpoint)
        <x-ui.panel wire:key="endpoint-{{ $endpoint->id }}" class="p-0!">
            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-3">
                <div class="min-w-0">
                    <p class="font-medium break-all">{{ $endpoint->url }}</p>
                    <p class="text-sm text-muted">{{ implode(', ', $endpoint->events) }}</p>
                </div>
                <div class="flex gap-1">
                    @if ($endpoint->disabled_at)
                        <x-ui.button size="sm" wire:click="turnOn({{ $endpoint->id }})">{{ __('Turn on') }}</x-ui.button>
                    @else
                        <x-ui.button size="sm" wire:click="test({{ $endpoint->id }})">{{ __('Send a test') }}</x-ui.button>
                    @endif
                    <x-ui.button size="sm" variant="quiet" wire:click="delete({{ $endpoint->id }})" :wire:confirm="__('Delete this webhook and its history?')">{{ __('Delete') }}</x-ui.button>
                </div>
            </div>

            @if ($endpoint->disabled_at)
                <p class="border-t border-line bg-bad-soft px-4 py-2 text-sm text-bad">{{ __('Turned off after :count failed messages in a row. Fix your server, then turn it on again.', ['count' => WebhookEndpoint::MAX_FAILURES]) }}</p>
            @endif

            @if ($endpoint->deliveries->isNotEmpty())
                <ul class="divide-y divide-line border-t border-line text-sm">
                    @foreach ($endpoint->deliveries as $delivery)
                        <li wire:key="delivery-{{ $delivery->id }}" class="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-2">
                            <x-ui.badge :tone="$delivery->status->tone()" class="sm:w-24">{{ $delivery->status->label() }}</x-ui.badge>
                            <span>{{ $delivery->event }}</span>
                            <span class="min-w-0 flex-1 text-muted">
                                {{ $delivery->error ?? ($delivery->response_status ? __('Your server answered :status', ['status' => $delivery->response_status]) : '') }}
                                @if ($delivery->attempts > 1) ({{ __(':count attempts', ['count' => $delivery->attempts]) }}) @endif
                            </span>
                            <span class="text-muted">{{ $delivery->created_at->diffForHumans(short: true) }}</span>
                            @if ($delivery->status === DeliveryStatus::Failed)
                                <x-ui.button size="sm" variant="quiet" wire:click="resend({{ $delivery->id }})">{{ __('Send again') }}</x-ui.button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.panel>
    @endforeach
</section>
