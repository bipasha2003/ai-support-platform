<?php

use App\Models\User;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Organization;
use Livewire\Livewire;

test('a new user is sent to create a company', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertRedirect(route('organizations.create'));
});

test('a user with one company goes straight to it', function () {
    $user = User::factory()->create();
    $company = Organization::factory()->withAdmin($user)->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('organizations.show', $company));
});

test('a user with several companies chooses one', function () {
    $user = User::factory()->create();
    [$first, $second] = Organization::factory()->count(2)->withAdmin($user)->create();
    $other = Organization::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee($first->name)
        ->assertSee($second->name)
        ->assertDontSee($other->name);
});

test('creating a company makes the creator its admin', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::tenancy.create-organization')
        ->set('name', 'ShoeKart')
        ->call('create')
        ->assertRedirect(route('organizations.show', 'shoekart'));

    expect($user->roleIn(Organization::sole()))->toBe(Role::Admin);
});

test('companies with the same name get different addresses', function () {
    foreach (range(1, 2) as $ignored) {
        Livewire::actingAs(User::factory()->create())
            ->test('pages::tenancy.create-organization')
            ->set('name', 'ShoeKart')
            ->call('create')
            ->assertHasNoErrors();
    }

    expect(Organization::where('name', 'ShoeKart')->distinct()->count('slug'))->toBe(2);
});

test('a name without usable letters still gets an address', function () {
    Livewire::actingAs(User::factory()->create())
        ->test('pages::tenancy.create-organization')
        ->set('name', '!!!')
        ->call('create')
        ->assertHasNoErrors();

    expect(Organization::sole()->slug)->toBe('company');
});

test('unverified users cannot create a company', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('organizations.create'))
        ->assertRedirect(route('verification.notice'));
});
