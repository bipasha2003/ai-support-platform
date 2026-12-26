<?php

namespace App\Modules\Assist\Actions;

use App\Modules\Assist\Enums\DraftStatus;
use App\Modules\Assist\Enums\SuggestionStatus;
use App\Modules\Assist\Jobs\DraftArticle;
use App\Modules\Assist\Models\AiDraft;
use App\Modules\Assist\Models\ArticleSuggestion;
use Illuminate\Support\Facades\DB;

/**
 * Starts a suggested article when an agent answers something the AI could not.
 */
class SuggestArticle
{
    public function handle(int $ticketId, int $replyId): void
    {
        DB::transaction(function () use ($ticketId, $replyId): void {
            $draft = AiDraft::query()->where('ticket_id', $ticketId)->latest('id')->first();

            if ($draft?->status !== DraftStatus::NoAnswer) {
                return;
            }

            $suggestion = ArticleSuggestion::query()->createOrFirst(
                ['reply_id' => $replyId],
                ['ticket_id' => $ticketId, 'question_id' => $draft->message_id, 'status' => SuggestionStatus::Queued],
            );

            if ($suggestion->wasRecentlyCreated) {
                DraftArticle::dispatch($suggestion->id)->afterCommit();
            }
        });
    }
}
