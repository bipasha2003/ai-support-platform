<?php

namespace App\Modules\Tenancy\Exceptions;

use LogicException;

class CrossOrganizationWrite extends LogicException
{
    /** @param class-string $model */
    public function __construct(string $model)
    {
        parent::__construct("Refused to write [{$model}] that belongs to another company.");
    }
}
