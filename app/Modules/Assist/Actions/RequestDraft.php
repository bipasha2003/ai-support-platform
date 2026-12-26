<?php

namespace App\Modules\Assist\Actions;

use App\Modules\Assist\Enums\DraftStatus;
use App\Modules\Assist\Jobs\GenerateDraft;
use App\Modules\Assist\Models\AiDraft;
use Illuminate\Support\Facades\DB;

class RequestDraft
{
    public function __construct(private SupersedeDrafts $supersede) {}

    public function handle(int $ticketId, int $messageId): void
    {
        DB::transaction(function () use ($ticketId, $messageId): void {
            $this->supersede->handle($ticketId, exceptMessageId: $messageId);

            $draft = AiDraft::query()->createOrFirst(
                ['message_id' => $messageId],
                ['ticket_id' => $ticketId, 'status' => DraftStatus::Queued],
            );

            if ($draft->wasRecentlyCreated) {
                GenerateDraft::dispatch($draft->id)->afterCommit();
            }
        });
    }

    public function retry(int $draftId): void
    {
        DB::transaction(function () use ($draftId): void {
            $draft = AiDraft::query()->lockForUpdate()->findOrFail($draftId);

            if ($draft->status->canRetry()) {
                $draft->update(['status' => DraftStatus::Queued]);
                GenerateDraft::dispatch($draft->id)->afterCommit();
            }
        });
    }
}
