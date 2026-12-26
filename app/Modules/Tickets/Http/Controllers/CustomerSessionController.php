<?php

namespace App\Modules\Tickets\Http\Controllers;

use App\Modules\Tickets\Models\Customer;
use App\Modules\Tickets\Support\CurrentCustomer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Opened from the emailed sign-in link. The routes check the link's signature.
 */
class CustomerSessionController
{
    /**
     * Shows a button instead of signing in at once, because some mail
     * scanners open every link and would use it up.
     */
    public function create(Request $request): View
    {
        return view('pages::portal.confirm-sign-in', [
            'email' => $request->query('email'),
            'action' => $request->fullUrl(),
        ]);
    }

    public function store(Request $request, CurrentCustomer $current): RedirectResponse
    {
        $signature = $request->string('signature')->toString();

        // Cache::add only succeeds once, so each link works once.
        if (! Cache::add('portal-link-used:'.$signature, true, now()->addHour())) {
            return redirect()->route('portal.sign-in')->with('link-used', true);
        }

        // The link was sent to this address, so the customer has proved they own it.
        $current->signIn(Customer::query()->firstOrCreate(['email' => $request->query('email')]));

        return redirect()->intended(route('portal.tickets.index'));
    }

    public function destroy(CurrentCustomer $current): RedirectResponse
    {
        $current->signOut();

        return redirect()->route('portal.sign-in');
    }
}
