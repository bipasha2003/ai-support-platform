<?php

namespace App\Modules\Tenancy\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Agent = 'agent';

    public function label(): string
    {
        return match ($this) {
            self::Admin => __('Admin'),
            self::Agent => __('Agent'),
        };
    }
}
