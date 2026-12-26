<?php

namespace App\Modules\Tenancy\Actions;

use App\Models\User;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateOrganization
{
    public function __construct(private CurrentOrganization $current) {}

    public function handle(User $owner, string $name): Organization
    {
        return DB::transaction(function () use ($owner, $name): Organization {
            $organization = $this->createWithUniqueSlug($name);

            $this->current->runFor($organization, fn () => $organization->memberships()->create([
                'user_id' => $owner->id,
                'role' => Role::Admin,
            ]));

            return $organization;
        });
    }

    private function createWithUniqueSlug(string $name): Organization
    {
        $base = Str::slug(Str::limit($name, 60, '')) ?: 'company';

        try {
            // The nested transaction keeps the outer one usable if the slug is taken.
            return DB::transaction(fn () => Organization::create(['name' => $name, 'slug' => $base]));
        } catch (UniqueConstraintViolationException) {
            return Organization::create(['name' => $name, 'slug' => $base.'-'.Str::lower(Str::random(8))]);
        }
    }
}
