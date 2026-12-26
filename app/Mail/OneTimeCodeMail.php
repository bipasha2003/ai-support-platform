<?php

namespace App\Mail;

use App\Support\EmailCodes;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Encrypted on the queue, because the code grants access.
 */
class OneTimeCodeMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public string $senderName, public string $code)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __(':code is your :sender code', ['code' => $this->code, 'sender' => $this->senderName]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.one-time-code', with: ['minutes' => EmailCodes::MINUTES_VALID]);
    }
}
