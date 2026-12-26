<?php

namespace App\Modules\Assist\Jobs;

use App\Modules\Assist\Agents\ArticleDrafter;
use App\Modules\Assist\Enums\SuggestionStatus;
use App\Modules\Assist\Models\ArticleSuggestion;
use App\Modules\Assist\Support\Sentences;
use App\Modules\Knowledge\Contracts\MeaningComparison;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Str;
use Laravel\Ai\Responses\StructuredAgentResponse;
use Throwable;

#[Tries(3)]
#[Backoff([30, 120])]
#[Timeout(240)]
class DraftArticle implements ShouldQueue
{
    use Queueable;

    public function __construct(private int $suggestionId) {}

    public function handle(MeaningComparison $meaning): void
    {
        $suggestion = ArticleSuggestion::query()->with(['question', 'reply', 'ticket.customer'])->find($this->suggestionId);

        if ($suggestion === null || $suggestion->status !== SuggestionStatus::Queued) {
            return;
        }

        $question = mb_substr($suggestion->question->body, 0, 3000);
        $reply = mb_substr($suggestion->reply->body, 0, 5000);

        /** @var StructuredAgentResponse $response */
        $response = new ArticleDrafter()->prompt(
            "<question>\n{$question}\n</question>\n\n<support_reply>\n{$reply}\n</support_reply>\n\nWrite the help article.",
            provider: array_filter([config('ai.default'), config('assist.fallback_provider')]),
        );

        $title = Str::limit(trim((string) $response['title']), 147);
        $body = $response['is_general'] === true ? $this->keepSupported($meaning, $reply, (string) $response['body']) : '';

        $useful = $title !== ''
            && $body !== ''
            && ! $this->isPersonal($title.' '.$body, $suggestion)
            && ! $this->isAlreadySuggested($meaning, $body);

        $suggestion->update($useful
            ? ['status' => SuggestionStatus::Ready, 'title' => $title, 'body' => $body]
            : ['status' => SuggestionStatus::NotUseful]);
    }

    public function failed(?Throwable $exception): void
    {
        ArticleSuggestion::query()
            ->whereKey($this->suggestionId)
            ->where('status', SuggestionStatus::Queued)
            ->update(['status' => SuggestionStatus::Failed]);
    }

    /**
     * Keep the sentences that say what the agent said. Numbers are compared
     * exactly, because "5 days" and "50 days" have almost the same meaning to an AI.
     */
    private function keepSupported(MeaningComparison $meaning, string $reply, string $body): string
    {
        $sentences = Sentences::split($body);
        $similarities = $meaning->similarities($reply, $sentences);

        return implode(' ', array_filter(
            $sentences,
            fn (string $sentence, int $index) => $similarities[$index] >= config('assist.minimum_article_support')
                && array_diff($this->numbers($sentence), $this->numbers($reply)) === [],
            ARRAY_FILTER_USE_BOTH,
        ));
    }

    /** @return list<string> */
    private function numbers(string $text): array
    {
        preg_match_all('/\d+(?:[.,]\d+)*/', $text, $matches);

        return array_map(fn (string $number) => str_replace(',', '', $number), $matches[0]);
    }

    /**
     * Articles are shown to every customer, so they may not name this one.
     */
    private function isPersonal(string $text, ArticleSuggestion $suggestion): bool
    {
        $customer = $suggestion->ticket->customer;
        $names = array_filter(preg_split('/\s+/', (string) $customer->name) ?: [], fn (string $name) => mb_strlen($name) > 2);

        return Str::contains($text, [$customer->email, ...$names], ignoreCase: true)
            || preg_match('/[^\s@]+@[^\s@]+\.[^\s@]+/', $text) === 1;
    }

    private function isAlreadySuggested(MeaningComparison $meaning, string $body): bool
    {
        $waiting = ArticleSuggestion::query()->where('status', SuggestionStatus::Ready)->latest('id')->limit(30)->pluck('body');

        return max([0, ...$meaning->similarities($body, array_values($waiting->filter()->all()))]) >= config('assist.duplicate_similarity');
    }
}
