<?php

namespace App\Modules\Knowledge\Jobs;

use App\Modules\Knowledge\Models\Article;
use App\Modules\Knowledge\Support\ArticleSplitter;
use App\Modules\Knowledge\Support\TextEmbedder;
use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Support\Facades\DB;

/**
 * Makes an article searchable by meaning.
 */
#[Backoff([10, 30, 60, 300])]
#[Timeout(120)]
class IndexArticle implements ShouldQueue
{
    use Queueable;

    public function __construct(private int $articleId) {}

    /**
     * Keep trying for a day. On a first start, the AI may still be downloading.
     */
    public function retryUntil(): DateTimeInterface
    {
        return now()->addDay();
    }

    public function handle(ArticleSplitter $splitter, TextEmbedder $embedder): void
    {
        $article = Article::query()->find($this->articleId);

        if ($article === null || $article->indexed_at !== null) {
            return;
        }

        $pieces = $splitter->split($article->body);

        // The title gives each piece context, such as which policy it belongs to.
        $vectors = $embedder->documents(array_map(fn (string $piece) => $article->title."\n\n".$piece, $pieces));

        DB::transaction(function () use ($article, $pieces, $vectors): void {
            $current = Article::query()->lockForUpdate()->find($article->id);

            // Edited while the AI was working. The edit queued its own job.
            if ($current === null || $current->content_hash !== $article->content_hash) {
                return;
            }

            $current->chunks()->delete();

            foreach ($pieces as $position => $piece) {
                $current->chunks()->create(['position' => $position, 'content' => $piece, 'embedding' => $vectors[$position]]);
            }

            $current->update(['indexed_at' => now()]);
        });
    }
}
