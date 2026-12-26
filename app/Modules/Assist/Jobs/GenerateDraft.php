<?php

namespace App\Modules\Assist\Jobs;

use App\Modules\Assist\Agents\ReplyDrafter;
use App\Modules\Assist\Enums\DraftStatus;
use App\Modules\Assist\Events\DraftChanged;
use App\Modules\Assist\Models\AiDraft;
use App\Modules\Knowledge\Contracts\ArticleMatch;
use App\Modules\Knowledge\Contracts\ArticleSearch;
use App\Modules\Tenancy\Support\CurrentOrganization;
use App\Modules\Tickets\Models\Ticket;
use App\Modules\Tickets\Models\TicketMessage;
use Closure;
use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\MaxExceptions;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Responses\StructuredAgentResponse;
use Throwable;

#[MaxExceptions(3)]
#[Backoff([10, 60])]
#[Timeout(240)]
class GenerateDraft implements ShouldQueue
{
    use Queueable;

    public function __construct(private int $draftId) {}

    /**
     * Waiting for articles does not count as a failure. Three errors do.
     */
    public function retryUntil(): DateTimeInterface
    {
        return now()->addHour();
    }

    public function handle(ArticleSearch $articles, CurrentOrganization $current): void
    {
        $draft = AiDraft::query()->with('ticket')->find($this->draftId);

        if ($draft === null || $draft->status !== DraftStatus::Queued) {
            return;
        }

        // An article that is not searchable yet might contain the answer.
        if ($articles->isPreparing()) {
            $this->release(15);

            return;
        }

        $messages = $draft->ticket->messages()->where('id', '<=', $draft->message_id)->latest('id')->limit(8)->get()->reverse();
        $matches = $articles->search($this->question($draft->ticket, $messages));

        if ($matches === []) {
            $this->finish(fn (AiDraft $draft) => $draft->update(['status' => DraftStatus::NoAnswer]));

            return;
        }

        /** @var StructuredAgentResponse $response */
        $response = new ReplyDrafter($current->get()->name)->prompt(
            $this->prompt($draft->ticket, $messages, $matches),
            provider: array_filter([config('ai.default'), config('assist.fallback_provider')]),
        );

        [$reply, $sources] = $response['can_answer'] === true
            ? $this->keepSupported($articles, (string) $response['reply'], $matches)
            : ['', []];
        $answered = $reply !== '';

        $this->finish(function (AiDraft $draft) use ($response, $answered, $reply, $sources): void {
            $draft->update([
                'status' => $answered ? DraftStatus::Ready : DraftStatus::NoAnswer,
                'body' => $answered ? $reply : null,
                'provider' => $response->meta->provider,
                'model' => $response->meta->model,
                'input_tokens' => $response->usage->inputTokens,
                'output_tokens' => $response->usage->outputTokens,
            ]);

            $draft->sources()->delete();

            foreach ($sources as $source) {
                $draft->sources()->create([
                    'article_id' => $source->articleId,
                    'title' => $source->title,
                    'excerpt' => $source->excerpt,
                    'similarity' => $source->similarity,
                ]);
            }
        });
    }

    public function failed(?Throwable $exception): void
    {
        $this->finish(fn (AiDraft $draft) => $draft->update(['status' => DraftStatus::Failed]));
    }

    /**
     * Save the result, unless the conversation moved on while the AI was working.
     *
     * @param  Closure(AiDraft): mixed  $save
     */
    private function finish(Closure $save): void
    {
        DB::transaction(function () use ($save): void {
            $draft = AiDraft::query()->lockForUpdate()->find($this->draftId);

            if ($draft?->status === DraftStatus::Queued) {
                $save($draft);
                DraftChanged::announce($draft);
            }
        });
    }

    /**
     * Compare each sentence with the articles, and keep only what they support.
     *
     * The AI is not asked for its sources, because it can name wrong ones. The
     * first sentence holds the answer, so without support for it nothing is kept.
     *
     * @param  list<ArticleMatch>  $given
     * @return array{string, list<ArticleMatch>} The reply and the articles behind it
     */
    private function keepSupported(ArticleSearch $articles, string $reply, array $given): array
    {
        $givenIds = array_map(fn (ArticleMatch $match) => $match->articleId, $given);
        $kept = [];
        $sources = [];

        foreach (preg_split('/(?<=[.!?।])\s+/u', trim($reply), flags: PREG_SPLIT_NO_EMPTY) ?: [] as $index => $sentence) {
            $match = $articles->search($sentence, limit: 1)[0] ?? null;
            $supported = $match !== null
                && $match->similarity >= config('assist.minimum_support')
                && in_array($match->articleId, $givenIds, true);

            if ($supported) {
                $kept[] = $sentence;
                $sources[$match->articleId] ??= $match;
            } elseif ($index === 0) {
                return ['', []];
            }
        }

        return [implode(' ', $kept), array_values($sources)];
    }

    /** @param Collection<int, TicketMessage> $messages */
    private function question(Ticket $ticket, Collection $messages): string
    {
        // A short follow-up such as "size 9" only makes sense with what came before it.
        $recent = $messages->reject(fn (TicketMessage $message) => $message->isFromAgent())->take(-2)->pluck('body')->implode("\n");

        return mb_substr($ticket->subject."\n".$recent, 0, 4000);
    }

    /**
     * @param  Collection<int, TicketMessage>  $messages
     * @param  list<ArticleMatch>  $matches
     */
    private function prompt(Ticket $ticket, Collection $messages, array $matches): string
    {
        $articles = collect($matches)
            ->map(fn (ArticleMatch $match) => "{$match->title}\n{$match->excerpt}")
            ->implode("\n\n");

        $conversation = $messages
            ->map(fn (TicketMessage $message) => ($message->isFromAgent() ? 'Support: ' : 'Customer: ').mb_substr($message->body, 0, 3000))
            ->implode("\n\n");

        return <<<TEXT
            <help_articles>
            {$articles}
            </help_articles>

            <conversation subject="{$ticket->subject}">
            {$conversation}
            </conversation>

            Draft a reply to the customer's last message.
            TEXT;
    }
}
