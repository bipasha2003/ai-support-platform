<?php

namespace App\Modules\Assist\Actions;

use App\Modules\Assist\Enums\DraftStatus;
use App\Modules\Assist\Events\DraftChanged;
use App\Modules\Assist\Exceptions\DraftUnavailable;
use App\Modules\Assist\Models\AiDraft;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tickets\Actions\ReplyAsAgent;
use Illuminate\Support\Facades\DB;

/**
 * Nothing the AI writes reaches a customer except through approve().
 */
class ReviewDraft
{
    public function __construct(private ReplyAsAgent $reply) {}

    public function approve(Membership $agent, int $draftId, string $body): void
    {
        DB::transaction(function () use ($agent, $draftId, $body): void {
            $draft = $this->lockReady($draftId);

            // Refused if anyone has written since the message this draft answers.
            $this->reply->handle($agent, $draft->ticket_id, $body, lastSeenMessageId: $draft->message_id);

            $draft->update([
                'status' => DraftStatus::Approved,
                'reviewed_by_id' => $agent->id,
                'reviewed_at' => now(),
                'was_edited' => trim($body) !== trim((string) $draft->body),
            ]);
        });
    }

    public function dismiss(Membership $agent, int $draftId): void
    {
        DB::transaction(function () use ($agent, $draftId): void {
            $draft = $this->lockReady($draftId);

            $draft->update(['status' => DraftStatus::Dismissed, 'reviewed_by_id' => $agent->id, 'reviewed_at' => now()]);

            DraftChanged::announce($draft);
        });
    }

    private function lockReady(int $draftId): AiDraft
    {
        $draft = AiDraft::query()->lockForUpdate()->findOrFail($draftId);

        return $draft->status === DraftStatus::Ready ? $draft : throw new DraftUnavailable;
    }
}
