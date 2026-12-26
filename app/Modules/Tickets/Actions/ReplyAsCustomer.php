<?php

namespace App\Modules\Tickets\Actions;

use App\Modules\Tickets\Enums\AuthorType;
use App\Modules\Tickets\Enums\TicketStatus;
use App\Modules\Tickets\Events\CustomerMessageReceived;
use App\Modules\Tickets\Events\TicketChanged;
use App\Modules\Tickets\Exceptions\TicketRuleViolation;
use App\Modules\Tickets\Models\Customer;
use App\Modules\Tickets\Models\TicketMessage;
use Illuminate\Support\Facades\DB;

class ReplyAsCustomer
{
    public function handle(Customer $customer, int $ticketId, string $body): TicketMessage
    {
        return DB::transaction(function () use ($customer, $ticketId, $body): TicketMessage {
            $ticket = $customer->tickets()->lockForUpdate()->findOrFail($ticketId);

            if ($ticket->status === TicketStatus::Closed) {
                throw TicketRuleViolation::closed();
            }

            $message = $ticket->messages()->create([
                'author_type' => AuthorType::Customer,
                'author_name' => $customer->displayName(),
                'body' => $body,
            ]);

            $ticket->update(['last_message_at' => now()]);
            $ticket->moveTo(TicketStatus::Open, $customer->displayName());

            TicketChanged::announce($ticket);
            CustomerMessageReceived::dispatch($ticket->id, $message->id);

            return $message;
        });
    }
}
