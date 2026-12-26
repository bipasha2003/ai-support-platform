<?php

namespace App\Modules\Tickets\Support;

use Closure;
use Illuminate\Broadcasting\BroadcastException;

/**
 * Job middleware that logs a failed broadcast instead of retrying it.
 */
class DropFailedBroadcasts
{
    public function handle(object $job, Closure $next): void
    {
        try {
            $next($job);
        } catch (BroadcastException $exception) {
            report($exception);
        }
    }
}
