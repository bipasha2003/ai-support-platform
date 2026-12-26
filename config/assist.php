<?php

return [

    /*
     * Used when the main AI provider is overloaded, rate limited or unreachable.
     * Leave empty to retry the main provider only.
     */
    'fallback_provider' => env('AI_FALLBACK_PROVIDER'),

    /*
     * How alike a sentence in a draft and an article must be, from 0 to 1, to
     * count as supported. Measured with nomic-embed-text: real facts scored 0.64
     * and up, and most invented ones scored below 0.62. Measure again after
     * changing the embedding model.
     */
    'minimum_support' => (float) env('AI_MINIMUM_SUPPORT', 0.63),

];
