<?php

namespace App\Modules\Tickets\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A customer opened a ticket or replied to one.
 */
class CustomerMessageReceived implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public int $ticketId, public int $messageId) {}
}
