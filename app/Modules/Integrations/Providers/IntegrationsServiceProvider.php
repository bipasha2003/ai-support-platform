<?php

namespace App\Modules\Integrations\Providers;

use App\Modules\Integrations\Actions\QueueWebhook;
use App\Modules\Integrations\Console\PruneIntegrationsCommand;
use App\Modules\Integrations\Enums\WebhookEvent;
use App\Modules\Integrations\Jobs\DeliverWebhook;
use App\Modules\Integrations\Support\ApiCaller;
use App\Modules\Integrations\Support\WebhookPayload;
use App\Modules\Tickets\Events\AgentReplied;
use App\Modules\Tickets\Events\CustomerMessageReceived;
use App\Modules\Tickets\Events\TicketOpened;
use App\Modules\Tickets\Events\TicketStatusChanged;
use App\Modules\Tickets\Models\Ticket;
use App\Modules\Tickets\Models\TicketMessage;
use Closure;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\ServiceProvider;

class IntegrationsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('api-token', fn (Request $request) => Limit::perMinute(120)
            ->by('token:'.ApiCaller::token($request)?->getKey()));

        Route::middleware('web')->group(__DIR__.'/../routes.php');
        Route::prefix('api/v1')->name('api.')->middleware('api')->group(__DIR__.'/../api.php');

        Queue::route(DeliverWebhook::class, queue: 'webhooks');

        $this->commands([PruneIntegrationsCommand::class]);
        Schedule::command(PruneIntegrationsCommand::class)->daily()->onOneServer();

        Event::listen(fn (TicketOpened $event) => $this->announce(WebhookEvent::TicketCreated, fn () => [
            'ticket' => $this->ticket($event->ticketId),
        ]));

        Event::listen(fn (TicketStatusChanged $event) => $this->announce(WebhookEvent::TicketStatusChanged, fn () => [
            'ticket' => $this->ticket($event->ticketId),
            'from' => $event->from->value,
            'to' => $event->to->value,
        ]));

        Event::listen(fn (CustomerMessageReceived $event) => $this->announceMessage($event->ticketId, $event->messageId));
        Event::listen(fn (AgentReplied $event) => $this->announceMessage($event->ticketId, $event->messageId));
    }

    private function announceMessage(int $ticketId, int $messageId): void
    {
        $this->announce(WebhookEvent::MessageCreated, fn () => [
            'ticket' => $this->ticket($ticketId),
            'message' => WebhookPayload::message(TicketMessage::query()->findOrFail($messageId)),
        ]);
    }

    /**
     * rescue(): a problem with webhooks must never stop someone from replying.
     *
     * @param  Closure(): array<string, mixed>  $data
     */
    private function announce(WebhookEvent $event, Closure $data): void
    {
        rescue(fn () => app(QueueWebhook::class)->handle($event, $data));
    }

    /** @return array<string, mixed> */
    private function ticket(int $id): array
    {
        return WebhookPayload::ticket(Ticket::query()->with('customer')->findOrFail($id));
    }
}
