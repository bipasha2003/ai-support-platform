<?php

namespace App\Modules\Tickets\Http\Controllers;

use App\Modules\Tickets\Support\CurrentCustomer;
use Illuminate\Http\RedirectResponse;

class CustomerSessionController
{
    public function destroy(CurrentCustomer $current): RedirectResponse
    {
        $current->signOut();

        return redirect()->route('portal.sign-in');
    }
}
