<?php

namespace App\Modules\Assist\Actions;

use App\Modules\Assist\Enums\DraftStatus;
use App\Modules\Assist\Models\AiDraft;

/**
 * Retires a ticket's drafts once the conversation has moved on.
 */
class SupersedeDrafts
{
    public function handle(int $ticketId, ?int $exceptMessageId = null): void
    {
        AiDraft::query()
            ->where('ticket_id', $ticketId)
            ->whereIn('status', DraftStatus::unfinished())
            ->when($exceptMessageId, fn ($query) => $query->where('message_id', '!=', $exceptMessageId))
            ->update(['status' => DraftStatus::Superseded]);
    }
}
