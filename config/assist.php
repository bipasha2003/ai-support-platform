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

    /*
     * How alike a sentence in a suggested article and the agent's reply must be.
     * Measured with nomic-embed-text: real facts scored 0.75 and up. A sentence
     * planted by a customer scored 0.63.
     */
    'minimum_article_support' => (float) env('AI_MINIMUM_ARTICLE_SUPPORT', 0.72),

    /*
     * Above this, a suggestion counts as a copy of one that is already waiting.
     */
    'duplicate_similarity' => (float) env('AI_DUPLICATE_SIMILARITY', 0.9),

];
