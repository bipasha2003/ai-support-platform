<?php

namespace App\Modules\Tenancy\Actions;

use App\Models\User;
use App\Modules\Tenancy\Exceptions\TenancyRuleViolation;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Illuminate\Support\Facades\DB;

/**
 * Prepares an account for deletion. A company with no other members is
 * deleted too. A company that would lose its only admin blocks the deletion.
 */
class LeaveAllOrganizations
{
    public function __construct(private CurrentOrganization $current) {}

    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $organizations = Organization::query()
                ->whereKey($user->organizations()->pluck('organizations.id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($organizations as $organization) {
                $this->current->runFor($organization, fn () => $this->leave($user, $organization));
            }
        });
    }

    private function leave(User $user, Organization $organization): void
    {
        if (Membership::query()->count() === 1) {
            $organization->delete();

            return;
        }

        $membership = Membership::query()->where('user_id', $user->id)->firstOrFail();

        if ($membership->isLastAdmin()) {
            throw TenancyRuleViolation::lastAdmin($organization);
        }

        $membership->delete();
    }
}
