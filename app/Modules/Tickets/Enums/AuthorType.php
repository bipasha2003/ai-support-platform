<?php

namespace App\Modules\Tickets\Enums;

enum AuthorType: string
{
    case Customer = 'customer';
    case Agent = 'agent';
}
