<?php

namespace App\Modules\Integrations\Support;

use App\Modules\Tenancy\Models\Organization;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Who is calling the API. Laravel calls this the "user", but here it is a company.
 */
class ApiCaller
{
    public static function company(Request $request): ?Organization
    {
        /** @var mixed $caller */
        $caller = $request->user();

        return $caller instanceof Organization ? $caller : null;
    }

    public static function token(Request $request): ?PersonalAccessToken
    {
        $token = self::company($request)?->currentAccessToken();

        return $token instanceof PersonalAccessToken ? $token : null;
    }
}
