<?php

namespace App\Modules\Tenancy\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Encrypted on the queue because the URL contains the secret token.
 */
class InvitationMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $companyName,
        public string $inviterName,
        public string $url,
    ) {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Join :company on :app', [
            'company' => $this->companyName,
            'app' => config('app.name'),
        ]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.invitation');
    }
}
