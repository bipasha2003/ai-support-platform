<?php

namespace App\Modules\Tenancy\Models\Concerns;

use App\Modules\Tenancy\Exceptions\CrossOrganizationWrite;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Models\Scopes\OrganizationScope;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Limits a model to the current company.
 *
 * Reads are filtered by a global scope. Saves and deletes are checked here,
 * because Eloquent does not apply global scopes to them.
 *
 * @phpstan-require-extends Model
 */
trait BelongsToOrganization
{
    public static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope(new OrganizationScope);

        static::saving(function (Model $model): void {
            if ($model->getAttribute('organization_id') === null) {
                $model->setAttribute('organization_id', app(CurrentOrganization::class)->id());
            }

            self::refuseOtherOrganizations($model);
        });

        static::deleting(self::refuseOtherOrganizations(...));
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    private static function refuseOtherOrganizations(Model $model): void
    {
        $current = app(CurrentOrganization::class)->id();

        $isForeign = $model->getAttribute('organization_id') !== $current
            || $model->getOriginal('organization_id', $current) !== $current;

        if ($isForeign) {
            throw new CrossOrganizationWrite($model::class);
        }
    }
}
