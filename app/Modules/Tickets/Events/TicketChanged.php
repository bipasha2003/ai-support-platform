<?php

namespace App\Modules\Tickets\Events;

use App\Modules\Tickets\Models\Ticket;
use App\Modules\Tickets\Support\DropFailedBroadcasts;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Tells open pages to reload a ticket.
 *
 * It carries only the ticket number. Each page then loads the ticket through
 * the normal access checks, so a connection that should have been closed
 * never receives anything private.
 *
 * If the live server is down, the error is logged and the update is dropped,
 * because pages reload their data when they reconnect.
 */
class TicketChanged implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public int $number,
        private int $organizationId,
        private int $customerId,
    ) {}

    public static function announce(Ticket $ticket): void
    {
        self::dispatch($ticket->number, $ticket->organization_id, $ticket->customer_id);
    }

    /** @return list<PrivateChannel> */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("organizations.{$this->organizationId}.tickets"),
            new PrivateChannel("customers.{$this->customerId}.tickets"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'ticket.changed';
    }

    /** @return array{number: int} */
    public function broadcastWith(): array
    {
        return ['number' => $this->number];
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [new DropFailedBroadcasts];
    }
}
