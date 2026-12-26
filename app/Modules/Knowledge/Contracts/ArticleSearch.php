<?php

namespace App\Modules\Knowledge\Contracts;

/**
 * What other modules may use from Knowledge.
 */
interface ArticleSearch
{
    /**
     * Find the parts of the current company's published articles that are
     * closest in meaning to a question, best match first.
     *
     * @return list<ArticleMatch>
     */
    public function search(string $question, int $limit = 4): array;

    /**
     * True while a published article is still being made searchable.
     */
    public function isPreparing(): bool;
}
