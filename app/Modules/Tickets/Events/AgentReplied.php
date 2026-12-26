<?php

namespace App\Modules\Tickets\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class AgentReplied implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public int $ticketId, public int $messageId) {}
}
