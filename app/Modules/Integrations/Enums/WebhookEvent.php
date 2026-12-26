<?php

namespace App\Modules\Integrations\Enums;

enum WebhookEvent: string
{
    case TicketCreated = 'ticket.created';
    case TicketStatusChanged = 'ticket.status_changed';
    case MessageCreated = 'message.created';

    public function label(): string
    {
        return match ($this) {
            self::TicketCreated => __('A ticket is opened'),
            self::TicketStatusChanged => __('A ticket changes status'),
            self::MessageCreated => __('A customer or agent writes a message'),
        };
    }
}
