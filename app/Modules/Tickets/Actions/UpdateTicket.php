<?php

namespace App\Modules\Tickets\Actions;

use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tickets\Enums\TicketEventType;
use App\Modules\Tickets\Enums\TicketPriority;
use App\Modules\Tickets\Enums\TicketStatus;
use App\Modules\Tickets\Events\TicketChanged;
use App\Modules\Tickets\Models\Ticket;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Changes agents make beside the conversation.
 */
class UpdateTicket
{
    public function status(int $ticketId, TicketStatus $status, string $actorName): void
    {
        $this->locked($ticketId, fn (Ticket $ticket) => $ticket->moveTo($status, $actorName));
    }

    public function assignee(int $ticketId, ?int $membershipId, string $actorName): void
    {
        $member = $membershipId === null ? null : Membership::query()->findOrFail($membershipId);

        $this->locked($ticketId, fn (Ticket $ticket) => $ticket->assignTo($member, $actorName));
    }

    public function priority(int $ticketId, TicketPriority $priority, string $actorName): void
    {
        $this->locked($ticketId, function (Ticket $ticket) use ($priority, $actorName): void {
            if ($ticket->priority === $priority) {
                return;
            }

            $previous = $ticket->priority;
            $ticket->update(['priority' => $priority]);
            $ticket->record(TicketEventType::PriorityChanged, $actorName, ['from' => $previous->value, 'to' => $priority->value]);
        });
    }

    /** @param Closure(Ticket): void $change */
    private function locked(int $ticketId, Closure $change): void
    {
        DB::transaction(function () use ($ticketId, $change): void {
            $ticket = Ticket::query()->lockForUpdate()->findOrFail($ticketId);

            $change($ticket);

            TicketChanged::announce($ticket);
        });
    }
}
