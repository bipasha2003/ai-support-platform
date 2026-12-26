<?php

namespace App\Modules\Tenancy\Http\Controllers;

use App\Models\User;
use App\Modules\Tenancy\Actions\AcceptInvitation;
use App\Modules\Tenancy\Exceptions\TenancyRuleViolation;
use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\Organization;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InvitationController
{
    public function show(Request $request, string $token): Response
    {
        $invitation = Invitation::findByToken($token);

        if ($invitation === null || ! $invitation->isUsable()) {
            return response()->view('pages::tenancy.invitation-unavailable', status: 404);
        }

        if ($request->user() === null) {
            // Return here after logging in or registering.
            $request->session()->put('url.intended', $request->url());
        }

        return response()->view('pages::tenancy.invitation', [
            'invitation' => $invitation,
            'organization' => Organization::query()->findOrFail($invitation->organization_id),
            'token' => $token,
        ]);
    }

    public function store(string $token, #[CurrentUser] User $user, AcceptInvitation $accept): RedirectResponse
    {
        try {
            $organization = $accept->handle($user, $token);
        } catch (TenancyRuleViolation $violation) {
            return back()->withErrors(['invitation' => $violation->getMessage()]);
        }

        return redirect()->route('organizations.show', $organization);
    }
}
