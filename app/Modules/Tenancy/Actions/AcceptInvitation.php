<?php

namespace App\Modules\Tenancy\Actions;

use App\Models\User;
use App\Modules\Tenancy\Exceptions\TenancyRuleViolation;
use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AcceptInvitation
{
    public function __construct(private CurrentOrganization $current) {}

    public function handle(User $user, string $token): Organization
    {
        $found = Invitation::findByToken($token) ?? throw TenancyRuleViolation::invitationUnavailable();
        $organization = Organization::query()->findOrFail($found->organization_id);

        return $this->current->runFor($organization, fn () => DB::transaction(function () use ($user, $found, $organization): Organization {
            Organization::query()->lockForUpdate()->findOrFail($organization->id);

            // Read again under the lock: it may have been used or replaced meanwhile.
            $invitation = Invitation::query()->find($found->id);

            if ($invitation === null || ! $invitation->isUsable()) {
                throw TenancyRuleViolation::invitationUnavailable();
            }

            if (Str::lower($user->email) !== $invitation->email) {
                throw TenancyRuleViolation::invitationForSomeoneElse();
            }

            Membership::query()->firstOrCreate(['user_id' => $user->id], ['role' => $invitation->role]);

            $invitation->update(['accepted_at' => now()]);

            // The secret link was only sent to this address, so opening it proves ownership.
            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }

            return $organization;
        }));
    }
}
