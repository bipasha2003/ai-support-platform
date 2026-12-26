<?php

namespace App\Modules\Tickets\Exceptions;

use App\Modules\Tickets\Enums\TicketStatus;
use DomainException;

/**
 * A business rule was broken. The message is safe to show to the user.
 */
class TicketRuleViolation extends DomainException
{
    public static function closed(): self
    {
        return new self(__('This ticket is closed. Please open a new one.'));
    }

    public static function invalidStatusChange(TicketStatus $from, TicketStatus $to): self
    {
        return new self(__('A ticket cannot go from ":from" to ":to".', ['from' => $from->label(), 'to' => $to->label()]));
    }

    public static function newerMessageExists(): self
    {
        return new self(__('A new message arrived while you were writing. Check it, then send your reply again.'));
    }
}
