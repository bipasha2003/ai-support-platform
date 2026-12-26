<?php

namespace App\Modules\Assist\Enums;

enum SuggestionStatus: string
{
    case Queued = 'queued';
    case Ready = 'ready';
    /** The reply was only about this customer, or is already covered. */
    case NotUseful = 'not_useful';
    case Failed = 'failed';
    case Published = 'published';
    case Dismissed = 'dismissed';
}
