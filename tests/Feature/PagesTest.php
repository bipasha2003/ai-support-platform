<?php

use App\Models\User;
use App\Modules\Tenancy\Models\Organization;

test('every staff page opens for an admin', function (string $path) {
    $user = User::factory()->create();
    $company = Organization::factory()->withAdmin($user)->create();

    $this->actingAs($user)->get(str_replace('{company}', "/o/{$company->slug}", $path))->assertOk();
})->with([
    '{company}', '{company}/tickets', '{company}/tickets/settings', '{company}/articles', '{company}/articles/new', '{company}/team',
    '/companies/create', '/settings/profile', '/settings/appearance', '/',
]);
