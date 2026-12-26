<?php

namespace App\Modules\Knowledge\Support;

use App\Modules\Knowledge\Actions\SaveArticle;
use App\Modules\Knowledge\Contracts\ArticlePublisher;

class ArticlePublishing implements ArticlePublisher
{
    public function __construct(private SaveArticle $save) {}

    public function publish(string $title, string $body): int
    {
        return $this->save->handle(null, $title, $body, publish: true)->id;
    }
}
