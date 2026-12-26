<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Illuminate\Database\Seeder;

/**
 * Two demo companies. Safe to run more than once. Every password is "password".
 */
class DatabaseSeeder extends Seeder
{
    public function run(CurrentOrganization $current): void
    {
        $this->company($current, 'ShoeKart', [
            ['Priya Shah', 'priya@shoekart.test', Role::Admin],
            ['Arjun Rao', 'arjun@shoekart.test', Role::Agent],
        ]);

        $this->company($current, 'GreenGrocer', [
            ['Meera Iyer', 'meera@greengrocer.test', Role::Admin],
        ]);
    }

    /** @param list<array{string, string, Role}> $members */
    private function company(CurrentOrganization $current, string $name, array $members): void
    {
        $organization = Organization::query()->firstOrCreate(['slug' => str($name)->slug()->toString()], ['name' => $name]);

        $current->runFor($organization, function () use ($members): void {
            foreach ($members as [$memberName, $email, $role]) {
                $user = User::query()->firstWhere('email', $email)
                    ?? User::factory()->create(['name' => $memberName, 'email' => $email]);

                Membership::query()->firstOrCreate(['user_id' => $user->id], ['role' => $role]);
            }
        });
    }
}
