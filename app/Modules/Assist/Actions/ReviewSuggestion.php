<?php

namespace App\Modules\Assist\Actions;

use App\Modules\Assist\Enums\SuggestionStatus;
use App\Modules\Assist\Exceptions\SuggestionUnavailable;
use App\Modules\Assist\Models\ArticleSuggestion;
use App\Modules\Knowledge\Contracts\ArticlePublisher;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Support\Facades\DB;

class ReviewSuggestion
{
    public function __construct(private ArticlePublisher $articles) {}

    public function publish(Membership $admin, int $suggestionId, string $title, string $body): void
    {
        DB::transaction(function () use ($admin, $suggestionId, $title, $body): void {
            $suggestion = $this->lockReady($suggestionId);

            $suggestion->update([
                'status' => SuggestionStatus::Published,
                'article_id' => $this->articles->publish($title, $body),
                'reviewed_by_id' => $admin->id,
                'reviewed_at' => now(),
            ]);
        });
    }

    public function dismiss(Membership $admin, int $suggestionId): void
    {
        DB::transaction(fn () => $this->lockReady($suggestionId)->update([
            'status' => SuggestionStatus::Dismissed,
            'reviewed_by_id' => $admin->id,
            'reviewed_at' => now(),
        ]));
    }

    private function lockReady(int $suggestionId): ArticleSuggestion
    {
        $suggestion = ArticleSuggestion::query()->lockForUpdate()->findOrFail($suggestionId);

        return $suggestion->status === SuggestionStatus::Ready ? $suggestion : throw new SuggestionUnavailable;
    }
}
