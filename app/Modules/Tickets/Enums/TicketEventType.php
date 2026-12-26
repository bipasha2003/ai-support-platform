<?php

namespace App\Modules\Tickets\Enums;

enum TicketEventType: string
{
    case Opened = 'opened';
    case StatusChanged = 'status_changed';
    case PriorityChanged = 'priority_changed';
    case Assigned = 'assigned';
    case Unassigned = 'unassigned';
    case Overdue = 'overdue';
}
