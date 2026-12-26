<?php

namespace App\Modules\Tickets\Console;

use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Models\Scopes\OrganizationScope;
use App\Modules\Tenancy\Support\CurrentOrganization;
use App\Modules\Tickets\Actions\EscalateTicket;
use App\Modules\Tickets\Models\Ticket;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tickets:escalate-overdue')]
#[Description('Email admins about tickets that missed their first-reply deadline')]
class EscalateOverdueTicketsCommand extends Command
{
    public function handle(CurrentOrganization $current, EscalateTicket $escalate): int
    {
        // The only query that looks across companies. It reads IDs, and each
        // ticket is then handled inside its own company.
        $overdue = Ticket::query()
            ->withoutGlobalScope(OrganizationScope::class)
            ->overdue()
            ->oldest('first_response_due_at')
            ->limit(500)
            ->get(['id', 'organization_id'])
            ->groupBy('organization_id');

        $total = 0;

        foreach (Organization::query()->findMany($overdue->keys()) as $organization) {
            $current->runFor($organization, function () use ($overdue, $organization, $escalate, &$total): void {
                foreach ($overdue->get($organization->id, []) as $ticket) {
                    // One failure must not stop the other companies' alerts.
                    $total += rescue(fn () => (int) $escalate->handle($ticket->id), 0);
                }
            });
        }

        $this->components->info("Escalated {$total} tickets.");

        return self::SUCCESS;
    }
}
