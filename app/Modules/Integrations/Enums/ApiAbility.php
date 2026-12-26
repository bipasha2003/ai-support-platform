<?php

namespace App\Modules\Integrations\Enums;

enum ApiAbility: string
{
    case ReadTickets = 'tickets:read';
    case WriteTickets = 'tickets:write';
}
