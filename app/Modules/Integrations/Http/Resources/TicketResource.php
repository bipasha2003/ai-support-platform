<?php

namespace App\Modules\Integrations\Http\Resources;

use App\Modules\Tickets\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/**
 * @mixin Ticket
 */
class TicketResource extends JsonApiResource
{
    /** @var array<string, class-string> */
    public $relationships = ['messages' => MessageResource::class];

    /** The number people see in the app, so nobody has to deal with two kinds of ID. */
    public function toId(Request $request): string
    {
        return (string) $this->number;
    }

    /** @return array<string, mixed> */
    public function toAttributes(Request $request): array
    {
        return [
            'subject' => $this->subject,
            'status' => $this->status->value,
            'priority' => $this->priority->value,
            'customer_name' => $this->customer->name,
            'customer_email' => $this->customer->email,
            'assigned_to' => $this->assignee?->user->name,
            'first_responded_at' => $this->first_responded_at?->toIso8601ZuluString(),
            'last_message_at' => $this->last_message_at->toIso8601ZuluString(),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }

    /** @return array<string, string> */
    public function toLinks(Request $request): array
    {
        return ['self' => route('api.tickets.show', $this->number)];
    }
}
