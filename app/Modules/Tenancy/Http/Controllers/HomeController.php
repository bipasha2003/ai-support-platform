<?php

namespace App\Modules\Tenancy\Http\Controllers;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Sends a signed-in user to the right company.
 */
class HomeController
{
    public function __invoke(#[CurrentUser] User $user): View|RedirectResponse
    {
        $organizations = $user->organizations()->orderBy('name')->get();

        return match ($organizations->count()) {
            0 => redirect()->route('organizations.create'),
            1 => redirect()->route('organizations.show', $organizations->first()),
            default => view('pages::tenancy.organizations', ['organizations' => $organizations]),
        };
    }
}
