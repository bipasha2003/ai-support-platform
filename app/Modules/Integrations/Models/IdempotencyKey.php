<?php

namespace App\Modules\Integrations\Models;

use App\Modules\Tenancy\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $key
 * @property string $request_hash
 * @property int|null $response_status
 * @property string|null $response_body
 */
#[Fillable(['response_status', 'response_body'])]
class IdempotencyKey extends Model
{
    use BelongsToOrganization;

    public const null UPDATED_AT = null;
}
