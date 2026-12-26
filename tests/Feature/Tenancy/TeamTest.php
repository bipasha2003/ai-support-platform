<?php

use App\Models\User;
use App\Modules\Tenancy\Actions\ChangeMemberRole;
use App\Modules\Tenancy\Actions\LeaveAllOrganizations;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Mail\InvitationMail;
use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    Mail::fake();

    $this->admin = User::factory()->create();
    $this->agent = User::factory()->create();
    $this->company = Organization::factory()->withAdmin($this->admin)->withMember($this->agent)->create();

    app(CurrentOrganization::class)->set($this->company);

    $this->membershipOf = fn (User $user) => Membership::where('user_id', $user->id)->sole();
    $this->teamPageAs = fn (User $user): Testable => Livewire::actingAs($user)->test('pages::tenancy.team');
    $this->invite = function (string $email, string $role = 'agent'): string {
        ($this->teamPageAs)($this->admin)->set('email', $email)->set('role', $role)->call('invite')->assertHasNoErrors();

        return str(Mail::queued(InvitationMail::class)->last()->url)->afterLast('/')->toString();
    };
});

test('an admin can invite someone', function () {
    $token = ($this->invite)('New@Example.com', 'admin');

    $invitation = Invitation::sole();

    expect($invitation->email)->toBe('new@example.com')
        ->and($invitation->role)->toBe(Role::Admin)
        ->and($invitation->invited_by_id)->toBe(($this->membershipOf)($this->admin)->id)
        ->and($invitation->token_hash)->not->toBe($token);

    Mail::assertQueued(InvitationMail::class, 'new@example.com');
});

test('agents can see the team but cannot change it', function (string $method, array $arguments) {
    $page = ($this->teamPageAs)($this->agent)
        ->assertSee($this->admin->email)
        ->assertDontSee('Send invitation');

    $page->set('email', 'new@example.com')->call($method, ...$arguments)->assertForbidden();
})->with([
    'invite' => ['invite', []],
    'cancel invitation' => ['cancelInvitation', [1]],
    'change role' => ['changeRole', [1, 'admin']],
    'remove' => ['remove', [1]],
]);

test('existing members cannot be invited again', function () {
    ($this->teamPageAs)($this->admin)
        ->set('email', strtoupper($this->agent->email))
        ->call('invite')
        ->assertHasErrors('email');

    Mail::assertNothingQueued();
});

test('inviting the same address again cancels the old link', function () {
    $old = ($this->invite)('new@example.com');
    $new = ($this->invite)('new@example.com');

    expect(Invitation::count())->toBe(1);
    $this->get(route('invitations.show', $old))->assertNotFound();
    $this->get(route('invitations.show', $new))->assertOk()->assertSee($this->company->name);
});

test('a company cannot send unlimited invitations', function () {
    foreach (range(1, 20) as $number) {
        ($this->invite)("person{$number}@example.com");
    }

    ($this->teamPageAs)($this->admin)->set('email', 'one-more@example.com')->call('invite')->assertHasErrors('email');
});

test('a new person can register from an invitation and join', function () {
    $token = ($this->invite)('new@example.com');
    app(CurrentOrganization::class)->clear();

    $this->post(route('logout'));
    $this->get(route('invitations.show', $token))->assertOk()->assertSee('Create an account');

    $this->post(route('register.store'), [
        'name' => 'New Person',
        'email' => 'new@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('invitations.show', $token));

    $this->post(route('invitations.accept', $token))->assertRedirect(route('organizations.show', $this->company));

    $user = User::firstWhere('email', 'new@example.com');

    expect($user->roleIn($this->company))->toBe(Role::Agent)
        ->and($user->hasVerifiedEmail())->toBeTrue();

    // The link only works once.
    $this->post(route('invitations.accept', $token))->assertSessionHasErrors('invitation');
});

test('an invitation cannot be used by a different account', function () {
    $token = ($this->invite)('new@example.com');
    $stranger = User::factory()->create();

    $this->actingAs($stranger)
        ->post(route('invitations.accept', $token))
        ->assertSessionHasErrors('invitation');

    expect($stranger->roleIn($this->company))->toBeNull();
});

test('expired and cancelled invitations do not work', function (Closure $invalidate) {
    $token = ($this->invite)('new@example.com');
    $invalidate->call($this);

    $this->actingAs($user = User::factory()->create(['email' => 'new@example.com']));

    $this->get(route('invitations.show', $token))->assertNotFound();
    $this->post(route('invitations.accept', $token))->assertSessionHasErrors('invitation');

    expect($user->roleIn($this->company))->toBeNull();
})->with([
    'expired' => [fn () => $this->travel(8)->days()],
    'cancelled' => [fn () => ($this->teamPageAs)($this->admin)->call('cancelInvitation', Invitation::sole()->id)],
]);

test('an admin can change roles and remove members', function () {
    $membership = ($this->membershipOf)($this->agent);

    ($this->teamPageAs)($this->admin)->call('changeRole', $membership->id, 'admin');
    expect($this->agent->roleIn($this->company))->toBe(Role::Admin);

    ($this->teamPageAs)($this->admin)->call('remove', $membership->id);
    expect($this->agent->roleIn($this->company))->toBeNull();
});

test('the last admin cannot step down or leave', function (string $method, array $arguments) {
    ($this->teamPageAs)($this->admin)->call($method, ($this->membershipOf)($this->admin)->id, ...$arguments);

    expect($this->admin->roleIn($this->company))->toBe(Role::Admin);
})->with([
    'step down' => ['changeRole', ['agent']],
    'leave' => ['remove', []],
]);

test('an admin cannot manage a member of another company', function () {
    $other = Organization::factory()->withAdmin($owner = User::factory()->create())->create();
    $foreign = inCompany($other, fn () => Membership::sole());

    expect(fn () => app(ChangeMemberRole::class)->handle($foreign->id, Role::Agent))
        ->toThrow(ModelNotFoundException::class)
        ->and($owner->roleIn($other))->toBe(Role::Admin);
});

test('deleting an account cannot leave a team without an admin', function () {
    Livewire::actingAs($this->admin)
        ->test('pages::settings.delete-user-modal')
        ->set('password', 'password')
        ->call('deleteUser')
        ->assertHasErrors('password');

    expect($this->admin->fresh())->not->toBeNull();
    $this->assertAuthenticated();
});

test('deleting an account also deletes companies that have nobody else', function () {
    $solo = User::factory()->create();
    $company = Organization::factory()->withAdmin($solo)->create();

    app(LeaveAllOrganizations::class)->handle($solo);

    expect($company->fresh())->toBeNull()
        ->and($this->company->fresh())->not->toBeNull();
});

test('the invitation email does not turn a company name into a link', function () {
    $html = (new InvitationMail('[Reset password](https://evil.example)', 'Mallory', 'https://app.example/invitations/x'))->render();

    expect($html)->not->toContain('href="https://evil.example"');
});
