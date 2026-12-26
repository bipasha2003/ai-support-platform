<?php

return [

    /*
     * The size of the vector column. Ollama's nomic-embed-text and Gemini both
     * support 768. After changing the embedding provider, run
     * "php artisan knowledge:reindex".
     */
    'dimensions' => 768,

    /*
     * How alike a question and an article must be, from 0 to 1.
     */
    'minimum_similarity' => (float) env('KNOWLEDGE_MINIMUM_SIMILARITY', 0.6),

    /*
     * Some models expect to be told which text is a question and which is a document.
     */
    'prefixes' => [
        'ollama' => ['query' => 'search_query: ', 'document' => 'search_document: '],
    ],

];
