<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    protected $model = Organization::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return ['name' => $name, 'slug' => Str::slug($name)];
    }

    public function withMember(User $user, Role $role = Role::Agent): static
    {
        return $this->afterCreating(function (Organization $organization) use ($user, $role): void {
            app(CurrentOrganization::class)->runFor(
                $organization,
                fn () => $organization->memberships()->create(['user_id' => $user->id, 'role' => $role]),
            );
        });
    }

    public function withAdmin(User $user): static
    {
        return $this->withMember($user, Role::Admin);
    }
}
