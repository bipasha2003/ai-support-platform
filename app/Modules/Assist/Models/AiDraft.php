<?php

namespace App\Modules\Assist\Models;

use App\Modules\Assist\Enums\DraftStatus;
use App\Modules\Tenancy\Models\Concerns\BelongsToOrganization;
use App\Modules\Tickets\Models\Ticket;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organization_id
 * @property int $ticket_id
 * @property int $message_id The customer message this draft answers
 * @property DraftStatus $status
 * @property string|null $body
 * @property string|null $provider
 * @property string|null $model
 * @property int $input_tokens
 * @property int $output_tokens
 * @property int|null $reviewed_by_id
 * @property bool $was_edited
 * @property Carbon|null $reviewed_at
 * @property-read Ticket $ticket
 */
#[Fillable(['ticket_id', 'message_id', 'status', 'body', 'provider', 'model', 'input_tokens', 'output_tokens', 'reviewed_by_id', 'was_edited', 'reviewed_at'])]
class AiDraft extends Model
{
    use BelongsToOrganization;

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /** @return HasMany<AiDraftSource, $this> */
    public function sources(): HasMany
    {
        return $this->hasMany(AiDraftSource::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => DraftStatus::class, 'was_edited' => 'boolean', 'reviewed_at' => 'datetime'];
    }
}
