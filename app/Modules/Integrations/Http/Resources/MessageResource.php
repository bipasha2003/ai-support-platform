<?php

namespace App\Modules\Integrations\Http\Resources;

use App\Modules\Tickets\Models\TicketMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/**
 * @mixin TicketMessage
 */
class MessageResource extends JsonApiResource
{
    /** @return array<string, mixed> */
    public function toAttributes(Request $request): array
    {
        return [
            'author_type' => $this->author_type->value,
            'author_name' => $this->author_name,
            'body' => $this->body,
            'created_at' => $this->created_at->toIso8601ZuluString(),
        ];
    }
}
