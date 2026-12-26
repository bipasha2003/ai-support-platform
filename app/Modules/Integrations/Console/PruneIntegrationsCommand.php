<?php

namespace App\Modules\Integrations\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Uses the tables directly, because it cleans up for every company at once.
 */
#[Signature('integrations:prune')]
#[Description('Delete idempotency keys after a day and webhook deliveries after 30 days')]
class PruneIntegrationsCommand extends Command
{
    public function handle(): int
    {
        $keys = DB::table('idempotency_keys')->where('created_at', '<', now()->subDay())->delete();
        $deliveries = DB::table('webhook_deliveries')->where('created_at', '<', now()->subDays(30))->delete();

        $this->components->info("Deleted {$keys} keys and {$deliveries} deliveries.");

        return self::SUCCESS;
    }
}
