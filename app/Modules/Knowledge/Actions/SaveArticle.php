<?php

namespace App\Modules\Knowledge\Actions;

use App\Modules\Knowledge\Jobs\IndexArticle;
use App\Modules\Knowledge\Models\Article;

class SaveArticle
{
    public function handle(?int $articleId, string $title, string $body, bool $publish): Article
    {
        $article = $articleId === null ? new Article : Article::query()->findOrFail($articleId);
        $hash = hash('sha256', $title."\n".$body);

        if ($article->content_hash !== $hash) {
            // Until the new text is indexed, the old text must not be used in answers.
            $article->indexed_at = null;
        }

        $article->fill(['title' => $title, 'body' => $body, 'is_published' => $publish, 'content_hash' => $hash])->save();

        if ($publish && $article->indexed_at === null) {
            IndexArticle::dispatch($article->id)->afterCommit();
        }

        return $article;
    }
}
