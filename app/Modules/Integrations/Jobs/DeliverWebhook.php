<?php

namespace App\Modules\Integrations\Jobs;

use App\Modules\Integrations\Enums\DeliveryStatus;
use App\Modules\Integrations\Exceptions\UnsafeWebhookUrl;
use App\Modules\Integrations\Models\WebhookDelivery;
use App\Modules\Integrations\Models\WebhookEndpoint;
use App\Modules\Integrations\Support\PublicAddress;
use App\Modules\Integrations\Support\WebhookSignature;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

#[Tries(6)]
#[Timeout(30)]
class DeliverWebhook implements ShouldQueue
{
    use Queueable;

    /** Seconds to wait before each new attempt: about eight hours in total. */
    public const array RETRY_AFTER = [10, 60, 600, 3600, 21600];

    public function __construct(private int $deliveryId) {}

    public function handle(PublicAddress $address): void
    {
        $delivery = WebhookDelivery::query()->with('endpoint')->find($this->deliveryId);

        if ($delivery === null || $delivery->status !== DeliveryStatus::Pending) {
            return;
        }

        if ($delivery->endpoint->disabled_at !== null) {
            $delivery->update(['status' => DeliveryStatus::Failed, 'error' => __('The webhook is turned off.')]);

            return;
        }

        [$status, $error] = $this->post($address, $delivery);

        $delivered = $status !== null && $status >= 200 && $status < 300;
        $delivery->fill(['attempts' => $delivery->attempts + 1, 'response_status' => $status, 'error' => $error]);

        if ($delivered) {
            $delivery->fill(['status' => DeliveryStatus::Delivered, 'delivered_at' => now()])->save();
            $delivery->endpoint->update(['failures_in_a_row' => 0]);

            return;
        }

        $delivery->save();
        $wait = self::RETRY_AFTER[$this->attempts() - 1] ?? null;
        $wait === null ? $this->giveUp($delivery) : $this->release($wait);
    }

    public function failed(?Throwable $exception): void
    {
        $delivery = WebhookDelivery::query()->with('endpoint')->find($this->deliveryId);

        if ($delivery?->status === DeliveryStatus::Pending) {
            $this->giveUp($delivery);
        }
    }

    /** @return array{int|null, string|null} The response status, or what went wrong */
    private function post(PublicAddress $address, WebhookDelivery $delivery): array
    {
        $url = $delivery->endpoint->url;
        $timestamp = now()->getTimestamp();

        try {
            // Checked on every attempt, because a name can start pointing somewhere else.
            ['host' => $host, 'ip' => $ip] = $address->resolve($url);

            $response = Http::withHeaders([
                'User-Agent' => 'Nextup-Webhooks/1.0',
                'webhook-id' => $delivery->message_id,
                'webhook-timestamp' => (string) $timestamp,
                'webhook-signature' => WebhookSignature::sign($delivery->endpoint->secret, $delivery->message_id, $timestamp, $delivery->payload),
            ])
                ->withBody($delivery->payload, 'application/json')
                ->connectTimeout(5)
                ->timeout(10)
                // A redirect could lead to a private address, so none are followed.
                ->withoutRedirecting()
                ->withOptions(self::connection($host, $ip))
                ->post($url);

            return [$response->status(), null];
        } catch (UnsafeWebhookUrl $unsafe) {
            return [null, $unsafe->getMessage()];
        } catch (ConnectionException|TransferException) {
            return [null, __('The server did not answer in time or refused the connection.')];
        }
    }

    /**
     * Connect to the address that was checked, instead of looking it up again.
     *
     * @return array<string, mixed>
     */
    public static function connection(string $host, string $ip): array
    {
        $target = str_contains($ip, ':') ? "[{$ip}]" : $ip;

        return [
            'proxy' => '',
            'curl' => [CURLOPT_RESOLVE => ["{$host}:443:{$target}"]],
            // Only the status is needed. A long answer goes to a temporary file, not into memory.
            'sink' => fopen('php://temp/maxmemory:65536', 'w+'),
        ];
    }

    private function giveUp(WebhookDelivery $delivery): void
    {
        DB::transaction(function () use ($delivery): void {
            $delivery->update(['status' => DeliveryStatus::Failed]);

            $endpoint = WebhookEndpoint::query()->lockForUpdate()->findOrFail($delivery->webhook_endpoint_id);
            $failures = $endpoint->failures_in_a_row + 1;

            $endpoint->update([
                'failures_in_a_row' => $failures,
                'disabled_at' => $failures >= WebhookEndpoint::MAX_FAILURES ? ($endpoint->disabled_at ?? now()) : $endpoint->disabled_at,
            ]);
        });
    }
}
