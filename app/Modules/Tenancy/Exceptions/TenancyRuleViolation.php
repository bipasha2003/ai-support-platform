<?php

namespace App\Modules\Tenancy\Exceptions;

use App\Modules\Tenancy\Models\Organization;
use DomainException;

/**
 * A business rule was broken. The message is safe to show to the user.
 */
class TenancyRuleViolation extends DomainException
{
    public static function lastAdmin(Organization $organization): self
    {
        return new self(__(':company needs at least one admin. Make someone else an admin first.', ['company' => $organization->name]));
    }

    public static function alreadyMember(): self
    {
        return new self(__('This person is already on the team.'));
    }

    public static function invitationUnavailable(): self
    {
        return new self(__('This invitation has expired or was already used.'));
    }

    public static function invitationForSomeoneElse(): self
    {
        return new self(__('This invitation was sent to a different email address.'));
    }
}
