<?php

namespace App\Modules\Knowledge\Support;

use Laravel\Ai\Embeddings;

/**
 * Turns text into lists of numbers. Texts with a similar meaning get similar numbers.
 */
class TextEmbedder
{
    /** @return array<int, float> */
    public function question(string $text): array
    {
        return $this->embed([$text], 'query')[0];
    }

    /**
     * @param  list<string>  $texts
     * @return array<int, array<int, float>>
     */
    public function documents(array $texts): array
    {
        return $this->embed($texts, 'document');
    }

    /**
     * @param  list<string>  $texts
     * @return array<int, array<int, float>>
     */
    private function embed(array $texts, string $kind): array
    {
        $prefix = config('knowledge.prefixes.'.config('ai.default_for_embeddings').'.'.$kind, '');

        return Embeddings::for(array_map(fn (string $text) => $prefix.$text, $texts))
            ->dimensions(config('knowledge.dimensions'))
            ->generate()
            ->embeddings;
    }
}
