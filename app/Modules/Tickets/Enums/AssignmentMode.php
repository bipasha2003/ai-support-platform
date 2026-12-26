<?php

namespace App\Modules\Tickets\Enums;

use App\Modules\Tickets\Assignment\AssignmentStrategy;
use App\Modules\Tickets\Assignment\LeastBusyAssignment;
use App\Modules\Tickets\Assignment\ManualAssignment;

enum AssignmentMode: string
{
    case Manual = 'manual';
    case LeastBusy = 'least_busy';

    public function strategy(): AssignmentStrategy
    {
        return match ($this) {
            self::Manual => new ManualAssignment,
            self::LeastBusy => new LeastBusyAssignment,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Manual => __('Leave unassigned'),
            self::LeastBusy => __('Assign to the least busy agent'),
        };
    }
}
