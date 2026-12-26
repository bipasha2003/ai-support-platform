<?php

namespace App\Modules\Integrations\Exceptions;

use DomainException;

/**
 * The message is safe to show to the user.
 */
class UnsafeWebhookUrl extends DomainException
{
    public static function invalid(): self
    {
        return new self(__('Use a full address that starts with https:// and has no username or port.'));
    }

    public static function notFound(): self
    {
        return new self(__('This address could not be found. Check the spelling, or try again in a moment.'));
    }

    public static function notPublic(): self
    {
        return new self(__('This address is not on the public internet.'));
    }
}
