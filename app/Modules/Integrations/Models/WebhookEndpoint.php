<?php

namespace App\Modules\Integrations\Models;

use App\Modules\Integrations\Enums\WebhookEvent;
use App\Modules\Tenancy\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $url
 * @property string $secret
 * @property list<string> $events
 * @property int $failures_in_a_row
 * @property Carbon|null $disabled_at
 */
#[Fillable(['url', 'secret', 'events', 'failures_in_a_row', 'disabled_at'])]
#[Hidden(['secret'])]
class WebhookEndpoint extends Model
{
    use BelongsToOrganization;

    /** After this many failed deliveries in a row, stop sending until an admin turns it back on. */
    public const int MAX_FAILURES = 10;

    /** @return HasMany<WebhookDelivery, $this> */
    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class);
    }

    public function wants(WebhookEvent $event): bool
    {
        return in_array($event->value, $this->events, true);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['secret' => 'encrypted', 'events' => 'array', 'disabled_at' => 'datetime'];
    }
}
