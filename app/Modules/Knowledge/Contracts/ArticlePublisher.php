<?php

namespace App\Modules\Knowledge\Contracts;

interface ArticlePublisher
{
    /**
     * Add an article to the current company and make it searchable.
     *
     * @return int The new article's ID
     */
    public function publish(string $title, string $body): int;
}
