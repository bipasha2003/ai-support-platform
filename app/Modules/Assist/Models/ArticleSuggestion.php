<?php

namespace App\Modules\Assist\Models;

use App\Modules\Assist\Enums\SuggestionStatus;
use App\Modules\Tenancy\Models\Concerns\BelongsToOrganization;
use App\Modules\Tickets\Models\Ticket;
use App\Modules\Tickets\Models\TicketMessage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A help article drafted from an agent's reply, waiting for an admin.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $ticket_id
 * @property int $question_id
 * @property int $reply_id
 * @property SuggestionStatus $status
 * @property string|null $title
 * @property string|null $body
 * @property int|null $article_id
 * @property int|null $reviewed_by_id
 * @property Carbon|null $reviewed_at
 * @property-read Ticket $ticket
 * @property-read TicketMessage $question
 * @property-read TicketMessage $reply
 */
#[Fillable(['ticket_id', 'question_id', 'reply_id', 'status', 'title', 'body', 'article_id', 'reviewed_by_id', 'reviewed_at'])]
class ArticleSuggestion extends Model
{
    use BelongsToOrganization;

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /** @return BelongsTo<TicketMessage, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(TicketMessage::class);
    }

    /** @return BelongsTo<TicketMessage, $this> */
    public function reply(): BelongsTo
    {
        return $this->belongsTo(TicketMessage::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => SuggestionStatus::class, 'reviewed_at' => 'datetime'];
    }
}
