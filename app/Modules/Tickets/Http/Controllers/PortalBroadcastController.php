<?php

namespace App\Modules\Tickets\Http\Controllers;

use App\Modules\Tickets\Support\CurrentCustomer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;

/**
 * Laravel's own endpoint checks staff logins. This one checks portal customers.
 */
class PortalBroadcastController
{
    public function __invoke(Request $request, CurrentCustomer $current): mixed
    {
        $request->setUserResolver(fn () => $current->get());

        return Broadcast::auth($request);
    }
}
