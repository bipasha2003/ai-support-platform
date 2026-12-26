<?php

namespace App\Modules\Knowledge\Contracts;

interface MeaningComparison
{
    /**
     * How close each text is in meaning to a reference text, from 0 to 1.
     *
     * @param  list<string>  $texts
     * @return list<float> In the same order as the texts
     */
    public function similarities(string $reference, array $texts): array;
}
