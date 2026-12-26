<?php

namespace App\Modules\Tickets\Models;

use App\Modules\Tenancy\Models\Concerns\BelongsToOrganization;
use App\Modules\Tickets\Enums\TicketEventType;
use App\Modules\Tickets\Enums\TicketPriority;
use App\Modules\Tickets\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One line of a ticket's history. Rows are only ever added.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $ticket_id
 * @property TicketEventType $type
 * @property string|null $actor_name
 * @property array<string, string> $data
 * @property Carbon $created_at
 */
#[Fillable(['type', 'actor_name', 'data'])]
class TicketEvent extends Model
{
    use BelongsToOrganization;

    public const null UPDATED_AT = null;

    public function description(): string
    {
        $actor = $this->actor_name ?? __('Automatic assignment');
        $to = $this->data['to'] ?? '';

        return match ($this->type) {
            TicketEventType::Opened => __(':actor opened the ticket', ['actor' => $actor]),
            TicketEventType::StatusChanged => __(':actor changed the status to :to', ['actor' => $actor, 'to' => TicketStatus::from($to)->label()]),
            TicketEventType::PriorityChanged => __(':actor changed the priority to :to', ['actor' => $actor, 'to' => TicketPriority::from($to)->label()]),
            TicketEventType::Assigned => $actor === $to
                ? __(':actor took the ticket', ['actor' => $actor])
                : __(':actor assigned the ticket to :to', ['actor' => $actor, 'to' => $to]),
            TicketEventType::Overdue => __('No reply before the deadline, admins were emailed'),
            TicketEventType::Unassigned => __(':actor removed the assignee', ['actor' => $actor]),
        };
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => TicketEventType::class, 'data' => 'array'];
    }
}
