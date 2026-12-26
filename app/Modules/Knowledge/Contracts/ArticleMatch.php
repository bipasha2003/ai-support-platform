<?php

namespace App\Modules\Knowledge\Contracts;

final readonly class ArticleMatch
{
    public function __construct(
        public int $articleId,
        public string $title,
        public string $excerpt,
        public float $similarity,
    ) {}
}
