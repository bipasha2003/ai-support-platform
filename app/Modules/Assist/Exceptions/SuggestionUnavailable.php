<?php

namespace App\Modules\Assist\Exceptions;

use DomainException;

/**
 * The message is safe to show to the user.
 */
class SuggestionUnavailable extends DomainException
{
    public function __construct()
    {
        parent::__construct(__('Someone already decided on this suggestion.'));
    }
}
