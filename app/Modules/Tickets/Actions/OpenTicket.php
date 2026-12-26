<?php

namespace App\Modules\Tickets\Actions;

use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use App\Modules\Tickets\Enums\AuthorType;
use App\Modules\Tickets\Enums\TicketEventType;
use App\Modules\Tickets\Enums\TicketPriority;
use App\Modules\Tickets\Enums\TicketStatus;
use App\Modules\Tickets\Events\CustomerMessageReceived;
use App\Modules\Tickets\Events\TicketChanged;
use App\Modules\Tickets\Events\TicketOpened;
use App\Modules\Tickets\Models\Customer;
use App\Modules\Tickets\Models\Ticket;
use App\Modules\Tickets\Models\TicketSettings;
use Illuminate\Support\Facades\DB;

class OpenTicket
{
    public function __construct(private CurrentOrganization $current) {}

    public function handle(Customer $customer, string $subject, string $body): Ticket
    {
        return DB::transaction(function () use ($customer, $subject, $body): Ticket {
            // One new ticket at a time per company, so numbers have no gaps or
            // duplicates and the workload count is correct.
            Organization::query()->lockForUpdate()->findOrFail($this->current->id());

            $settings = TicketSettings::current();

            $ticket = Ticket::create([
                'customer_id' => $customer->id,
                'number' => (int) Ticket::query()->max('number') + 1,
                'subject' => $subject,
                'status' => TicketStatus::Open,
                'priority' => TicketPriority::Normal,
                'last_message_at' => now(),
                'first_response_due_at' => $settings->first_response_minutes === null
                    ? null
                    : now()->addMinutes($settings->first_response_minutes),
            ]);

            $message = $ticket->messages()->create([
                'author_type' => AuthorType::Customer,
                'author_name' => $customer->displayName(),
                'body' => $body,
            ]);

            $ticket->record(TicketEventType::Opened, $customer->displayName());

            $assignee = $settings->assignment_mode->strategy()->choose();

            if ($assignee !== null) {
                $ticket->assignTo($assignee, actorName: null);
            }

            TicketChanged::announce($ticket);
            TicketOpened::dispatch($ticket->id);
            CustomerMessageReceived::dispatch($ticket->id, $message->id);

            return $ticket;
        });
    }
}
