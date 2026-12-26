<?php

namespace App\Modules\Tickets\Http\Middleware;

use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Selects the company whose public help portal is being visited.
 */
class SetPortalOrganization
{
    public function __construct(private CurrentOrganization $current) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $organization = Organization::query()->where('slug', $request->route('organization'))->firstOrFail();

        $this->current->set($organization);

        URL::defaults(['organization' => $organization->slug]);

        return $next($request);
    }
}
