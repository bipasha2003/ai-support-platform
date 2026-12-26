<?php

namespace App\Modules\Assist\Providers;

use App\Modules\Assist\Actions\RequestDraft;
use App\Modules\Assist\Actions\SuggestArticle;
use App\Modules\Assist\Actions\SupersedeDrafts;
use App\Modules\Assist\Jobs\DraftArticle;
use App\Modules\Assist\Jobs\GenerateDraft;
use App\Modules\Tickets\Events\AgentReplied;
use App\Modules\Tickets\Events\CustomerMessageReceived;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;

class AssistServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Queue::route(GenerateDraft::class, queue: 'ai');
        Queue::route(DraftArticle::class, queue: 'ai');

        // rescue(): a problem with drafts must never stop a customer or agent from replying.
        Event::listen(fn (CustomerMessageReceived $event) => rescue(
            fn () => app(RequestDraft::class)->handle($event->ticketId, $event->messageId),
        ));

        Event::listen(function (AgentReplied $event): void {
            // First, because it needs to see whether the AI had no answer.
            rescue(fn () => app(SuggestArticle::class)->handle($event->ticketId, $event->messageId));
            rescue(fn () => app(SupersedeDrafts::class)->handle($event->ticketId));
        });
    }
}
