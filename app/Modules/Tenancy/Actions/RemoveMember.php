<?php

namespace App\Modules\Tenancy\Actions;

use App\Modules\Tenancy\Exceptions\TenancyRuleViolation;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Illuminate\Support\Facades\DB;

class RemoveMember
{
    public function __construct(private CurrentOrganization $current) {}

    public function handle(int $membershipId): void
    {
        DB::transaction(function () use ($membershipId): void {
            $organization = Organization::query()->lockForUpdate()->findOrFail($this->current->id());
            $membership = Membership::query()->findOrFail($membershipId);

            if ($membership->isLastAdmin()) {
                throw TenancyRuleViolation::lastAdmin($organization);
            }

            $membership->delete();
        });
    }
}
