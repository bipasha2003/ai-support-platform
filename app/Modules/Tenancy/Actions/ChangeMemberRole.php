<?php

namespace App\Modules\Tenancy\Actions;

use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Exceptions\TenancyRuleViolation;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Illuminate\Support\Facades\DB;

class ChangeMemberRole
{
    public function __construct(private CurrentOrganization $current) {}

    public function handle(int $membershipId, Role $role): void
    {
        DB::transaction(function () use ($membershipId, $role): void {
            // The lock stops two admins from demoting each other at the same moment.
            $organization = Organization::query()->lockForUpdate()->findOrFail($this->current->id());
            $membership = Membership::query()->findOrFail($membershipId);

            if ($role !== Role::Admin && $membership->isLastAdmin()) {
                throw TenancyRuleViolation::lastAdmin($organization);
            }

            $membership->update(['role' => $role]);
        });
    }
}
