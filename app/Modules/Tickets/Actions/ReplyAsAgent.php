<?php

namespace App\Modules\Tickets\Actions;

use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Support\CurrentOrganization;
use App\Modules\Tickets\Enums\AuthorType;
use App\Modules\Tickets\Enums\TicketStatus;
use App\Modules\Tickets\Events\AgentReplied;
use App\Modules\Tickets\Events\TicketChanged;
use App\Modules\Tickets\Exceptions\TicketRuleViolation;
use App\Modules\Tickets\Mail\AgentRepliedMail;
use App\Modules\Tickets\Models\Ticket;
use App\Modules\Tickets\Models\TicketMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class ReplyAsAgent
{
    public function __construct(private CurrentOrganization $current) {}

    /**
     * @param  int  $lastSeenMessageId  The newest message on the agent's screen. If a customer
     *                                  or another agent has written since, the reply is refused.
     */
    public function handle(Membership $agent, int $ticketId, string $body, int $lastSeenMessageId, bool $resolve = false): TicketMessage
    {
        return DB::transaction(function () use ($agent, $ticketId, $body, $lastSeenMessageId, $resolve): TicketMessage {
            $ticket = Ticket::query()->lockForUpdate()->findOrFail($ticketId);

            if ($ticket->status === TicketStatus::Closed) {
                throw TicketRuleViolation::closed();
            }

            if ($ticket->messages()->where('id', '>', $lastSeenMessageId)->exists()) {
                throw TicketRuleViolation::newerMessageExists();
            }

            $name = $agent->user->name;

            $message = $ticket->messages()->create([
                'author_type' => AuthorType::Agent,
                'author_name' => $name,
                'membership_id' => $agent->id,
                'body' => $body,
            ]);

            $ticket->update([
                'last_message_at' => now(),
                'first_responded_at' => $ticket->first_responded_at ?? now(),
            ]);

            // Answering an unassigned ticket takes it.
            if ($ticket->assigned_membership_id === null) {
                $ticket->assignTo($agent, $name);
            }

            if ($resolve) {
                $ticket->moveTo(TicketStatus::Resolved, $name);
            } elseif ($ticket->status === TicketStatus::Open) {
                $ticket->moveTo(TicketStatus::Pending, $name);
            }

            $company = $this->current->get();

            Mail::to($ticket->customer->email)->queue(new AgentRepliedMail(
                companyName: $company->name,
                ticketNumber: $ticket->number,
                ticketSubject: $ticket->subject,
                url: route('portal.tickets.show', ['organization' => $company, 'number' => $ticket->number]),
            ));

            TicketChanged::announce($ticket);
            AgentReplied::dispatch($ticket->id, $message->id);

            return $message;
        });
    }
}
