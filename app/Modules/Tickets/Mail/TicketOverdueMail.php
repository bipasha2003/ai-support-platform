<?php

namespace App\Modules\Tickets\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TicketOverdueMail extends Mailable implements ShouldQueue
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
        return new Envelope(subject: __('Ticket #:number needs a first reply', ['number' => $this->ticketNumber]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.ticket-overdue');
    }
}
