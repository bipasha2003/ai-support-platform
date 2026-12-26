<?php

namespace App\Modules\Tickets\Enums;

enum TicketStatus: string
{
    case Open = 'open';
    case Pending = 'pending';
    case Resolved = 'resolved';
    case Closed = 'closed';

    /**
     * The only status changes the app allows. Closed is final.
     *
     * @return list<self>
     */
    public function nextStatuses(): array
    {
        return match ($this) {
            self::Open => [self::Pending, self::Resolved, self::Closed],
            self::Pending => [self::Open, self::Resolved, self::Closed],
            self::Resolved => [self::Open, self::Closed],
            self::Closed => [],
        };
    }

    public function canBecome(self $next): bool
    {
        return in_array($next, $this->nextStatuses(), true);
    }

    /**
     * Statuses that still need someone's attention.
     *
     * @return list<self>
     */
    public static function active(): array
    {
        return [self::Open, self::Pending];
    }

    public function label(): string
    {
        return match ($this) {
            self::Open => __('Open'),
            self::Pending => __('Waiting for customer'),
            self::Resolved => __('Resolved'),
            self::Closed => __('Closed'),
        };
    }

    public function customerLabel(): string
    {
        return match ($this) {
            self::Open => __('Waiting for our team'),
            self::Pending => __('Waiting for your reply'),
            self::Resolved => __('Resolved'),
            self::Closed => __('Closed'),
        };
    }

    /**
     * The colour of the status dot. Orange always means the customer is waiting for the team.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Open => 'waiting',
            self::Pending => 'brand',
            self::Resolved => 'good',
            self::Closed => 'neutral',
        };
    }
}
