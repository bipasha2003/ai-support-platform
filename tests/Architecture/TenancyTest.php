<?php

use App\Modules\Tenancy\Models\Concerns\BelongsToOrganization;
use App\Modules\Tenancy\Models\Organization;

test('every module model is limited to one company', function () {
    $models = collect(glob(__DIR__.'/../../app/Modules/*/Models/*.php'))
        ->map(fn (string $path) => 'App\\Modules\\'.str($path)->after('app/Modules/')->before('.php')->replace('/', '\\'))
        ->reject(fn (string $class) => $class === Organization::class);

    expect($models)->not->toBeEmpty();

    foreach ($models as $model) {
        expect(class_uses_recursive($model))->toContain(BelongsToOrganization::class);
    }
});
