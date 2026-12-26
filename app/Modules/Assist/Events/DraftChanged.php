<?php

namespace App\Modules\Assist\Events;

use App\Modules\Assist\Models\AiDraft;
use App\Modules\Tickets\Support\DropFailedBroadcasts;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Tells staff pages to reload a ticket's draft. Customers are never told about drafts.
 */
class DraftChanged implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(private int $organizationId, public int $ticketId) {}

    public static function announce(AiDraft $draft): void
    {
        self::dispatch($draft->organization_id, $draft->ticket_id);
    }

    /** @return list<PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel("organizations.{$this->organizationId}.tickets")];
    }

    public function broadcastAs(): string
    {
        return 'draft.changed';
    }

    /** @return array{ticketId: int} */
    public function broadcastWith(): array
    {
        return ['ticketId' => $this->ticketId];
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [new DropFailedBroadcasts];
    }
}
