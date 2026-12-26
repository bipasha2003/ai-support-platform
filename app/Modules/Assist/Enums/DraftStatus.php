<?php

namespace App\Modules\Assist\Enums;

enum DraftStatus: string
{
    case Queued = 'queued';
    case Ready = 'ready';
    case NoAnswer = 'no_answer';
    case Failed = 'failed';
    case Approved = 'approved';
    case Dismissed = 'dismissed';
    case Superseded = 'superseded';

    /**
     * Drafts that stop being useful once the conversation moves on.
     *
     * @return list<self>
     */
    public static function unfinished(): array
    {
        return [self::Queued, self::Ready, self::NoAnswer, self::Failed];
    }

    public function canRetry(): bool
    {
        return in_array($this, [self::NoAnswer, self::Failed, self::Dismissed], true);
    }
}
