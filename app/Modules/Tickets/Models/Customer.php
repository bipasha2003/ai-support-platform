<?php

namespace App\Modules\Tickets\Models;

use App\Modules\Tenancy\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Someone who asks a company for help. The same person can be a customer of
 * several companies, with a separate record in each.
 *
 * @property int $id
 * @property int $organization_id
 * @property string $email
 * @property string|null $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['email', 'name'])]
class Customer extends Model
{
    use BelongsToOrganization;

    /** @return HasMany<Ticket, $this> */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function displayName(): string
    {
        return $this->name ?? $this->email;
    }
}
