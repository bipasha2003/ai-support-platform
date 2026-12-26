<?php

namespace App\Modules\Tenancy\Actions;

use App\Models\User;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Exceptions\TenancyRuleViolation;
use App\Modules\Tenancy\Mail\InvitationMail;
use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class InviteMember
{
    public const int DAYS_VALID = 7;

    public function __construct(private CurrentOrganization $current) {}

    /**
     * Inviting the same address again replaces the earlier link.
     */
    public function handle(User $inviter, string $email, Role $role): Invitation
    {
        $email = Str::lower($email);

        return DB::transaction(function () use ($inviter, $email, $role): Invitation {
            $organization = Organization::query()->lockForUpdate()->findOrFail($this->current->id());

            if (Membership::query()->whereRelation('user', 'email', $email)->exists()) {
                throw TenancyRuleViolation::alreadyMember();
            }

            Invitation::query()->unaccepted()->where('email', $email)->delete();

            $token = Str::random(64);

            $invitation = Invitation::create([
                'invited_by_id' => Membership::query()->where('user_id', $inviter->id)->value('id'),
                'email' => $email,
                'role' => $role,
                'token_hash' => Invitation::hashToken($token),
                'expires_at' => now()->addDays(self::DAYS_VALID),
            ]);

            Mail::to($email)->queue(new InvitationMail(
                companyName: $organization->name,
                inviterName: $inviter->name,
                url: route('invitations.show', $token),
            ));

            return $invitation;
        });
    }
}
