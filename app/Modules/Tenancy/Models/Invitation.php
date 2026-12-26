<?php

namespace App\Modules\Tenancy\Models;

use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Concerns\BelongsToOrganization;
use App\Modules\Tenancy\Models\Scopes\OrganizationScope;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organization_id
 * @property int|null $invited_by_id
 * @property string $email
 * @property Role $role
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property Carbon|null $accepted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['invited_by_id', 'email', 'role', 'token_hash', 'expires_at', 'accepted_at'])]
#[Hidden(['token_hash'])]
class Invitation extends Model
{
    use BelongsToOrganization;

    /**
     * Only the hash is stored, so a leaked database does not leak usable links.
     */
    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Find an invitation from its emailed link. The visitor has no current
     * company yet, and the secret token is what grants access.
     */
    public static function findByToken(string $token): ?self
    {
        return self::query()
            ->withoutGlobalScope(OrganizationScope::class)
            ->firstWhere('token_hash', self::hashToken($token));
    }

    public function isUsable(): bool
    {
        return $this->accepted_at === null && $this->expires_at->isFuture();
    }

    /** @param Builder<self> $query */
    public function scopeUnaccepted(Builder $query): void
    {
        $query->whereNull('accepted_at');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }
}
