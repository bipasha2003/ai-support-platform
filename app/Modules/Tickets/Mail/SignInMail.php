<?php

namespace App\Modules\Tickets\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Encrypted on the queue because the URL signs the customer in.
 */
class SignInMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public const int MINUTES_VALID = 30;

    public function __construct(public string $companyName, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Sign in to :company support', ['company' => $this->companyName]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.customer-sign-in');
    }
}
