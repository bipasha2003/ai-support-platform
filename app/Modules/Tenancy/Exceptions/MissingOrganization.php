<?php

namespace App\Modules\Tenancy\Exceptions;

use LogicException;

class MissingOrganization extends LogicException
{
    public function __construct()
    {
        parent::__construct('Company data was accessed without a current company.');
    }
}
