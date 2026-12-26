<?php

namespace App\Listeners;

use Illuminate\Mail\Events\MessageSending;
use Symfony\Component\Mime\Address;

/**
 * Domains ending in ".test" never exist, so a real mail server would only
 * send back a failure notice. The demo accounts use them. Mailpit accepts
 * everything, so nothing is skipped there.
 */
class SkipFakeAddresses
{
    public function handle(MessageSending $event): ?bool
    {
        if (config('mail.mailers.smtp.host') === 'mailpit') {
            return null;
        }

        $real = array_filter(
            $event->message->getTo(),
            fn (Address $address) => ! str_ends_with(strtolower($address->getAddress()), '.test'),
        );

        // Returning false cancels the email.
        return $real === [] ? false : null;
    }
}
