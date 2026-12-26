<?php

use App\Models\User;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Exceptions\CrossOrganizationWrite;
use App\Modules\Tenancy\Exceptions\MissingOrganization;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->alice = User::factory()->create();
    $this->bob = User::factory()->create();
    $this->companyA = Organization::factory()->withAdmin($this->alice)->create();
    $this->companyB = Organization::factory()->withAdmin($this->bob)->create();
    $this->membershipB = inCompany($this->companyB, fn () => Membership::sole());
});

test('reading company data without a current company fails', function () {
    Membership::query()->get();
})->throws(MissingOrganization::class);

test('a company only reads its own data', function () {
    inCompany($this->companyA, function () {
        expect(Membership::pluck('user_id')->all())->toBe([$this->alice->id])
            ->and(Membership::find($this->membershipB->id))->toBeNull()
            ->and($this->companyB->memberships()->count())->toBe(0);
    });
});

test('bulk updates and deletes cannot reach another company', function () {
    inCompany($this->companyA, function () {
        expect(Membership::whereKey($this->membershipB->id)->update(['role' => Role::Agent]))->toBe(0)
            ->and(Membership::whereKey($this->membershipB->id)->delete())->toBe(0);
    });
});

test('a model loaded for one company cannot be saved for another', function () {
    inCompany($this->companyA, fn () => $this->membershipB->update(['role' => Role::Agent]));
})->throws(CrossOrganizationWrite::class);

test('a model loaded for one company cannot be deleted by another', function () {
    inCompany($this->companyA, fn () => $this->membershipB->delete());
})->throws(CrossOrganizationWrite::class);

test('a model cannot be moved into the current company', function () {
    inCompany($this->companyA, fn () => $this->membershipB->forceFill(['organization_id' => $this->companyA->id])->save());
})->throws(CrossOrganizationWrite::class);

test('the database refuses to link records from two companies', function () {
    DB::table('invitations')->insert([
        'organization_id' => $this->companyA->id,
        'invited_by_id' => $this->membershipB->id,
        'email' => 'new@example.com',
        'role' => 'agent',
        'token_hash' => str_repeat('a', 64),
        'expires_at' => now()->addDay(),
    ]);
})->throws(QueryException::class, 'invitations_inviter_same_organization');

test('another company looks the same as one that does not exist', function (string $path) {
    $this->actingAs($this->alice);

    $this->get("/o/{$this->companyA->slug}{$path}")->assertOk();
    $this->get("/o/{$this->companyB->slug}{$path}")->assertNotFound();
    $this->get("/o/no-such-company{$path}")->assertNotFound();
})->with(['', '/team']);

test('guests are asked to log in', function () {
    $this->get("/o/{$this->companyA->slug}")->assertRedirect(route('login'));
});

test('a removed member cannot keep using a page that is already open', function () {
    $agent = User::factory()->create();
    inCompany($this->companyA, fn () => Membership::create(['user_id' => $agent->id, 'role' => Role::Agent]));

    $this->actingAs($agent);
    $html = $this->get("/o/{$this->companyA->slug}/team")->assertOk()->getContent();
    preg_match('/wire:snapshot="([^"]+)"/', $html, $match);

    $refresh = fn () => $this->withHeader('X-Livewire', '1')->postJson(app('livewire')->getUpdateUri(), [
        'components' => [[
            'snapshot' => html_entity_decode($match[1]),
            'updates' => (object) [],
            'calls' => [['path' => '', 'method' => '$refresh', 'params' => []]],
        ]],
    ]);

    // Each real request starts with no company and no remembered checks.
    $startNewRequest = function () {
        app(CurrentOrganization::class)->clear();
        Livewire::flushState();
    };

    $startNewRequest();
    $refresh()->assertOk();

    inCompany($this->companyA, fn () => Membership::where('user_id', $agent->id)->delete());

    $startNewRequest();
    $refresh()->assertNotFound();
});

test('queued jobs run for the company that queued them', function () {
    config(['queue.default' => 'database']);

    foreach ([$this->companyA, $this->companyB] as $company) {
        inCompany($company, function () use ($company) {
            $key = "seen-by-{$company->id}";
            dispatch(fn () => Cache::put($key, Membership::pluck('user_id')->all()));
        });
    }

    expect(app(CurrentOrganization::class)->isSet())->toBeFalse();

    $this->artisan('queue:work', ['--stop-when-empty' => true, '--sleep' => 0, '--memory' => 1024]);

    expect(DB::table('failed_jobs')->count())->toBe(0)
        ->and(Cache::get("seen-by-{$this->companyA->id}"))->toBe([$this->alice->id])
        ->and(Cache::get("seen-by-{$this->companyB->id}"))->toBe([$this->bob->id]);
});

test('the previous company is restored after an error', function () {
    inCompany($this->companyA, function () {
        rescue(fn () => inCompany($this->companyB, fn () => throw new RuntimeException), report: false);

        expect(app(CurrentOrganization::class)->id())->toBe($this->companyA->id);
    });
});
