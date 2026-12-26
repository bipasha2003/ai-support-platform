<?php

namespace App\Modules\Tickets\Assignment;

use App\Modules\Tenancy\Models\Membership;

class ManualAssignment implements AssignmentStrategy
{
    public function choose(): ?Membership
    {
        return null;
    }
}
