<?php

namespace App\Modules\Assist\Support;

class Sentences
{
    /** @return list<string> */
    public static function split(string $text): array
    {
        return preg_split('/(?<=[.!?।])\s+/u', trim($text), flags: PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
