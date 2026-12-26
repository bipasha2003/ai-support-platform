<?php

namespace App\Modules\Integrations\Enums;

enum DeliveryStatus: string
{
    case Pending = 'pending';
    case Delivered = 'delivered';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Sending'),
            self::Delivered => __('Delivered'),
            self::Failed => __('Failed'),
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'waiting',
            self::Delivered => 'good',
            self::Failed => 'bad',
        };
    }
}
