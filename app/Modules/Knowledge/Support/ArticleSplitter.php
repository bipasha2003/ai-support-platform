<?php

namespace App\Modules\Knowledge\Support;

/**
 * Splits an article at blank lines into pieces of a useful size.
 */
class ArticleSplitter
{
    private const int TARGET_LENGTH = 900;

    /** @return list<string> */
    public function split(string $body): array
    {
        $pieces = [];
        $current = '';

        foreach ($this->paragraphs($body) as $paragraph) {
            if ($current !== '' && mb_strlen($current) + mb_strlen($paragraph) > self::TARGET_LENGTH) {
                $pieces[] = $current;
                $current = '';
            }

            $current = $current === '' ? $paragraph : $current."\n\n".$paragraph;
        }

        return $current === '' ? $pieces : [...$pieces, $current];
    }

    /** @return list<string> */
    private function paragraphs(string $body): array
    {
        $paragraphs = preg_split('/\R\s*\R/u', trim($body), flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $result = [];

        foreach ($paragraphs as $paragraph) {
            // One very long paragraph is cut between words.
            foreach (explode("\n\n", wordwrap(trim($paragraph), self::TARGET_LENGTH, "\n\n", cut_long_words: true)) as $part) {
                $result[] = $part;
            }
        }

        return $result;
    }
}
