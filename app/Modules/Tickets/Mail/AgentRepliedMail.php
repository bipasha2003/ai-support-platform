<?php

namespace App\Modules\Tickets\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class AgentRepliedMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $companyName,
        public int $ticketNumber,
        public string $ticketSubject,
        public string $url,
    ) {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __(':company replied to ticket #:number', [
            'company' => $this->companyName,
            'number' => $this->ticketNumber,
        ]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.agent-replied');
    }
}
