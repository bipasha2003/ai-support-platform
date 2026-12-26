<?php

namespace App\Modules\Integrations\Http\Middleware;

use App\Modules\Integrations\Support\ApiCaller;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The token decides the company. Nothing in the request can choose another one.
 */
class SetApiOrganization
{
    public function __construct(private CurrentOrganization $current) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $organization = ApiCaller::company($request) ?? abort(401);

        $this->current->set($organization);

        return $next($request);
    }
}
