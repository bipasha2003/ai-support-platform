<?php

namespace App\Modules\Tickets\Events;

use App\Modules\Tickets\Enums\TicketStatus;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class TicketStatusChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public int $ticketId, public TicketStatus $from, public TicketStatus $to) {}
}
