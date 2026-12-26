<?php

return [

    /*
     * Used when the main AI provider is overloaded, rate limited or unreachable.
     * Leave empty to retry the main provider only.
     */
    'fallback_provider' => env('AI_FALLBACK_PROVIDER'),

];
