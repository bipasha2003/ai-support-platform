<?php

namespace App\Modules\Assist\Exceptions;

use DomainException;

/**
 * The message is safe to show to the user.
 */
class DraftUnavailable extends DomainException
{
    public function __construct()
    {
        parent::__construct(__('This draft was already used or replaced.'));
    }
}
