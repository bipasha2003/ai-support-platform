<?php

namespace App\Modules\Tickets\Assignment;

use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tickets\Enums\TicketStatus;
use App\Modules\Tickets\Models\Ticket;

/**
 * Picks the agent with the fewest active tickets. The longest-serving agent wins a tie.
 */
class LeastBusyAssignment implements AssignmentStrategy
{
    public function choose(): ?Membership
    {
        $activeTickets = Ticket::query()
            ->whereIn('status', TicketStatus::active())
            ->whereNotNull('assigned_membership_id')
            ->groupBy('assigned_membership_id')
            ->selectRaw('assigned_membership_id, count(*) as total')
            ->pluck('total', 'assigned_membership_id');

        return Membership::query()
            ->where('role', Role::Agent)
            ->orderBy('id')
            ->get()
            ->sortBy(fn (Membership $agent) => $activeTickets->get($agent->id, 0))
            ->first();
    }
}
