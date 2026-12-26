<?php

namespace App\Modules\Integrations\Actions;

use App\Modules\Integrations\Enums\DeliveryStatus;
use App\Modules\Integrations\Enums\WebhookEvent;
use App\Modules\Integrations\Jobs\DeliverWebhook;
use App\Modules\Integrations\Models\WebhookDelivery;
use App\Modules\Integrations\Models\WebhookEndpoint;
use Closure;
use Illuminate\Support\Str;

/**
 * Creates one delivery for each endpoint that wants the event.
 */
class QueueWebhook
{
    /** @param Closure(): array<string, mixed> $data Only called when an endpoint wants the event */
    public function handle(WebhookEvent $event, Closure $data): void
    {
        $endpoints = WebhookEndpoint::query()->whereNull('disabled_at')->get()
            ->filter(fn (WebhookEndpoint $endpoint) => $endpoint->wants($event));

        if ($endpoints->isEmpty()) {
            return;
        }

        $details = $data();

        foreach ($endpoints as $endpoint) {
            $this->send($endpoint, $event->value, $details);
        }
    }

    /** @param array<string, mixed> $data */
    public function send(WebhookEndpoint $endpoint, string $event, array $data): WebhookDelivery
    {
        $id = (string) Str::uuid7();

        $delivery = $endpoint->deliveries()->create([
            'message_id' => $id,
            'event' => $event,
            'payload' => json_encode(
                ['id' => $id, 'type' => $event, 'timestamp' => now()->toIso8601ZuluString(), 'data' => $data],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
            ),
            'status' => DeliveryStatus::Pending,
        ]);

        DeliverWebhook::dispatch($delivery->id)->afterCommit();

        return $delivery;
    }
}
