<?php

namespace App\Modules\Tickets\Http\Middleware;

use App\Modules\Tickets\Support\CurrentCustomer;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireCustomer
{
    public function __construct(private CurrentCustomer $customer) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->customer->get() === null) {
            throw new AuthenticationException(redirectTo: route('portal.sign-in'));
        }

        return $next($request);
    }
}
