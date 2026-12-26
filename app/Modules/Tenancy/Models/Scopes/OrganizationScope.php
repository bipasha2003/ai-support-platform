<?php

namespace App\Modules\Tenancy\Models\Scopes;

use App\Modules\Tenancy\Support\CurrentOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * @implements Scope<Model>
 */
class OrganizationScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $builder->where(
            $model->qualifyColumn('organization_id'),
            app(CurrentOrganization::class)->id(),
        );
    }
}
