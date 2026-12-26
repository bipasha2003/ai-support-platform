<?php

namespace App\Modules\Knowledge\Support;

use App\Modules\Knowledge\Contracts\ArticleMatch;
use App\Modules\Knowledge\Contracts\ArticleSearch;
use App\Modules\Knowledge\Models\Article;
use App\Modules\Knowledge\Models\ArticleChunk;
use Illuminate\Database\Eloquent\Builder;

class VectorArticleSearch implements ArticleSearch
{
    public function __construct(private TextEmbedder $embedder) {}

    public function isPreparing(): bool
    {
        return Article::query()->where('is_published', true)->whereNull('indexed_at')->exists();
    }

    public function search(string $question, int $limit = 4): array
    {
        $searchable = fn (Builder $article) => $article->where('is_published', true)->whereNotNull('indexed_at');

        // Do not call the AI for a company that has nothing to search.
        if (ArticleChunk::query()->whereHas('article', $searchable)->doesntExist()) {
            return [];
        }

        $vector = $this->embedder->question($question);

        $chunks = ArticleChunk::query()
            ->select(['id', 'organization_id', 'article_id', 'content'])
            ->selectVectorDistance('embedding', $vector, as: 'distance')
            ->whereHas('article', $searchable)
            ->whereVectorSimilarTo('embedding', $vector, minSimilarity: config('knowledge.minimum_similarity'))
            ->with('article:id,organization_id,title')
            ->limit($limit)
            ->get();

        return array_values($chunks->map(fn (ArticleChunk $chunk) => new ArticleMatch(
            articleId: $chunk->article_id,
            title: $chunk->article->title,
            excerpt: $chunk->content,
            similarity: round(1 - (float) $chunk->getAttribute('distance'), 3),
        ))->all());
    }
}
