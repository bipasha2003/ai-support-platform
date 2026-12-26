<?php

namespace App\Modules\Tickets\Actions;

use App\Models\User;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Support\CurrentOrganization;
use App\Modules\Tickets\Enums\TicketEventType;
use App\Modules\Tickets\Events\TicketChanged;
use App\Modules\Tickets\Mail\TicketOverdueMail;
use App\Modules\Tickets\Models\Ticket;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Emails the admins about a ticket that missed its first-reply deadline.
 */
class EscalateTicket
{
    public function __construct(private CurrentOrganization $current) {}

    public function handle(int $ticketId): bool
    {
        return DB::transaction(function () use ($ticketId): bool {
            // The lock and the second check make sure each ticket is escalated only once.
            $ticket = Ticket::query()->overdue()->lockForUpdate()->find($ticketId);

            if ($ticket === null) {
                return false;
            }

            $ticket->update(['escalated_at' => now()]);
            $ticket->record(TicketEventType::Overdue, actorName: null);

            $company = $this->current->get();

            $admins = User::query()
                ->whereKey(Membership::query()->where('role', Role::Admin)->pluck('user_id'))
                ->pluck('email');

            foreach ($admins as $email) {
                Mail::to($email)->queue(new TicketOverdueMail(
                    companyName: $company->name,
                    ticketNumber: $ticket->number,
                    ticketSubject: $ticket->subject,
                    url: route('tickets.show', ['organization' => $company, 'number' => $ticket->number]),
                ));
            }

            TicketChanged::announce($ticket);

            return true;
        });
    }
}
