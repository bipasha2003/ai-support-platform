<?php

namespace App\Modules\Knowledge\Providers;

use App\Modules\Knowledge\Console\ReindexArticlesCommand;
use App\Modules\Knowledge\Contracts\ArticlePublisher;
use App\Modules\Knowledge\Contracts\ArticleSearch;
use App\Modules\Knowledge\Contracts\MeaningComparison;
use App\Modules\Knowledge\Jobs\IndexArticle;
use App\Modules\Knowledge\Support\ArticlePublishing;
use App\Modules\Knowledge\Support\EmbeddingComparison;
use App\Modules\Knowledge\Support\VectorArticleSearch;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class KnowledgeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ArticleSearch::class, VectorArticleSearch::class);
        $this->app->bind(ArticlePublisher::class, ArticlePublishing::class);
        $this->app->bind(MeaningComparison::class, EmbeddingComparison::class);
    }

    public function boot(): void
    {
        Route::middleware('web')->group(__DIR__.'/../routes.php');

        // Slow AI work has its own queue, so it never delays emails or live updates.
        Queue::route(IndexArticle::class, queue: 'ai');

        $this->commands([ReindexArticlesCommand::class]);
    }
}
