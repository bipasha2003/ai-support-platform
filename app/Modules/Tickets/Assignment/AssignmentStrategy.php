<?php

namespace App\Modules\Tickets\Assignment;

use App\Modules\Tenancy\Models\Membership;

/**
 * Decides who receives a new ticket. Called while the company row is locked.
 */
interface AssignmentStrategy
{
    public function choose(): ?Membership;
}
