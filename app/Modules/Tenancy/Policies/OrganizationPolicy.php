<?php

namespace App\Modules\Tenancy\Policies;

use App\Models\User;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Organization;

class OrganizationPolicy
{
    public function manageMembers(User $user, Organization $organization): bool
    {
        return $user->roleIn($organization) === Role::Admin;
    }

    /**
     * Delete articles and decide on suggested ones. Everyone on the team can write and edit.
     */
    public function manageArticles(User $user, Organization $organization): bool
    {
        return $user->roleIn($organization) === Role::Admin;
    }

    /**
     * API tokens and webhooks give access to every ticket.
     */
    public function manageIntegrations(User $user, Organization $organization): bool
    {
        return $user->roleIn($organization) === Role::Admin;
    }

    public function manageSettings(User $user, Organization $organization): bool
    {
        return $user->roleIn($organization) === Role::Admin;
    }
}
