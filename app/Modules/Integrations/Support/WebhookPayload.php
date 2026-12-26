<?php

namespace App\Modules\Integrations\Support;

use App\Modules\Tickets\Models\Ticket;
use App\Modules\Tickets\Models\TicketMessage;

/**
 * What a webhook says about a ticket. The names match the API.
 */
class WebhookPayload
{
    /** @return array<string, mixed> */
    public static function ticket(Ticket $ticket): array
    {
        return [
            'number' => $ticket->number,
            'subject' => $ticket->subject,
            'status' => $ticket->status->value,
            'priority' => $ticket->priority->value,
            'customer' => ['name' => $ticket->customer->name, 'email' => $ticket->customer->email],
            'created_at' => $ticket->created_at?->toIso8601ZuluString(),
        ];
    }

    /** @return array<string, mixed> */
    public static function message(TicketMessage $message): array
    {
        return [
            'id' => (string) $message->id,
            'author_type' => $message->author_type->value,
            'author_name' => $message->author_name,
            'body' => $message->body,
            'created_at' => $message->created_at->toIso8601ZuluString(),
        ];
    }
}
