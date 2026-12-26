<?php

namespace App\Modules\Knowledge\Console;

use App\Modules\Knowledge\Jobs\IndexArticle;
use App\Modules\Knowledge\Models\Article;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('knowledge:reindex')]
#[Description('Index every published article again, after changing the embedding provider')]
class ReindexArticlesCommand extends Command
{
    public function handle(CurrentOrganization $current): int
    {
        $total = 0;

        foreach (Organization::query()->lazyById() as $organization) {
            $current->runFor($organization, function () use (&$total): void {
                Article::query()->update(['indexed_at' => null]);

                foreach (Article::query()->where('is_published', true)->pluck('id') as $id) {
                    IndexArticle::dispatch($id);
                    $total++;
                }
            });
        }

        $this->components->info("Queued {$total} articles.");

        return self::SUCCESS;
    }
}
