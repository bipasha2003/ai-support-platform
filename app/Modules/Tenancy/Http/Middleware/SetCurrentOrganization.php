<?php

namespace App\Modules\Tenancy\Http\Middleware;

use App\Models\User;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Selects the company named in the URL, if the user belongs to it.
 *
 * Other companies return 404 instead of 403, so the response does not
 * reveal that they exist.
 */
class SetCurrentOrganization
{
    public function __construct(private CurrentOrganization $current) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $slug = $request->route('organization');

        abort_unless($user instanceof User && is_string($slug), 404);

        $organization = $user->organizations()->where('slug', $slug)->firstOrFail();

        $this->current->set($organization);

        URL::defaults(['organization' => $organization->slug]);

        return $next($request);
    }
}
