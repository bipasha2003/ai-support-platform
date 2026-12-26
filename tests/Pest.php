<?php

use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * Run a callback as if a request for this company were being handled.
 *
 * @template TReturn
 *
 * @param  Closure(): TReturn  $callback
 * @return TReturn
 */
function inCompany(Organization $organization, Closure $callback): mixed
{
    return app(CurrentOrganization::class)->runFor($organization, $callback);
}

/**
 * Stay in this company for the rest of the test, as the route middleware would.
 */
function enterCompany(Organization $organization): void
{
    app(CurrentOrganization::class)->set($organization);
    URL::defaults(['organization' => $organization->slug]);
}
