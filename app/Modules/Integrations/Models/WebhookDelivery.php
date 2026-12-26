<?php

namespace App\Modules\Integrations\Models;

use App\Modules\Integrations\Enums\DeliveryStatus;
use App\Modules\Tenancy\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organization_id
 * @property int $webhook_endpoint_id
 * @property string $message_id
 * @property string $event
 * @property string $payload
 * @property DeliveryStatus $status
 * @property int $attempts
 * @property int|null $response_status
 * @property string|null $error
 * @property Carbon|null $delivered_at
 * @property Carbon $created_at
 * @property-read WebhookEndpoint $endpoint
 */
#[Fillable(['message_id', 'event', 'payload', 'status', 'attempts', 'response_status', 'error', 'delivered_at'])]
class WebhookDelivery extends Model
{
    use BelongsToOrganization;

    public const null UPDATED_AT = null;

    /** @return BelongsTo<WebhookEndpoint, $this> */
    public function endpoint(): BelongsTo
    {
        return $this->belongsTo(WebhookEndpoint::class, 'webhook_endpoint_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => DeliveryStatus::class, 'delivered_at' => 'datetime'];
    }
}
