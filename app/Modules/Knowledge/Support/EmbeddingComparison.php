<?php

namespace App\Modules\Knowledge\Support;

use App\Modules\Knowledge\Contracts\MeaningComparison;

class EmbeddingComparison implements MeaningComparison
{
    public function __construct(private TextEmbedder $embedder) {}

    public function similarities(string $reference, array $texts): array
    {
        if ($texts === []) {
            return [];
        }

        $vectors = $this->embedder->documents([$reference, ...$texts]);
        $first = array_shift($vectors);

        return array_values(array_map(fn (array $vector) => $this->cosine($first, $vector), $vectors));
    }

    /**
     * @param  array<int, float>  $a
     * @param  array<int, float>  $b
     */
    private function cosine(array $a, array $b): float
    {
        $dot = $lengthA = $lengthB = 0.0;

        foreach ($a as $index => $value) {
            $dot += $value * $b[$index];
            $lengthA += $value ** 2;
            $lengthB += $b[$index] ** 2;
        }

        return $lengthA * $lengthB > 0 ? $dot / sqrt($lengthA * $lengthB) : 0.0;
    }
}
