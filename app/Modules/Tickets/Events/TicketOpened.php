<?php

namespace App\Modules\Tickets\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class TicketOpened implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public int $ticketId) {}
}
