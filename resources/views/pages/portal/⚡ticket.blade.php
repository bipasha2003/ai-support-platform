<?php

use App\Modules\Tickets\Actions\ReplyAsCustomer;
use App\Modules\Tickets\Enums\TicketStatus;
use App\Modules\Tickets\Exceptions\TicketRuleViolation;
use App\Modules\Tickets\Models\Ticket;
use App\Modules\Tickets\Support\CurrentCustomer;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Layout('layouts::portal')] class extends Component {
    #[Locked]
    public int $number;

    #[Locked]
    public int $customerId;

    #[Validate('required|string|max:10000')]
    public string $body = '';

    public function mount(CurrentCustomer $current): void
    {
        $this->customerId = $current->get()->id;
    }

    /** @param array{number?: int} $event */
    #[On('echo-private:customers.{customerId}.tickets,.ticket.changed')]
    public function ticketChanged(array $event): void
    {
        if (($event['number'] ?? null) !== $this->number) {
            $this->skipRender();
        }
    }

    #[On('live-updates-resumed')]
    public function refreshTicket(): void
    {
        // Livewire renders the page again after any action.
    }

    #[Computed]
    public function ticket(): Ticket
    {
        return app(CurrentCustomer::class)->get()->tickets()
            ->with(['messages' => fn ($query) => $query->oldest('id')])
            ->where('number', $this->number)
            ->firstOrFail();
    }

    public function reply(CurrentCustomer $current, ReplyAsCustomer $reply): void
    {
        $this->validate();

        try {
            $reply->handle($current->get(), $this->ticket->id, $this->body);
            $this->reset('body');
        } catch (TicketRuleViolation $violation) {
            $this->addError('body', $violation->getMessage());
        }

        unset($this->ticket);
    }

    public function render()
    {
        return $this->view()->title($this->ticket->subject);
    }
}; ?>

<section class="space-y-8">
    <x-ui.page-header :title="$this->ticket->subject" :back="route('portal.tickets.index')" :back-label="__('Your tickets')">
        <div class="flex flex-wrap items-center gap-3">
            {{ __('Ticket :number', ['number' => $this->ticket->number]) }}
            <x-ticket.status :status="$this->ticket->status" for-customer />
        </div>
    </x-ui.page-header>

    <div class="space-y-3" aria-live="polite">
        @foreach ($this->ticket->messages as $message)
            <x-ticket.message :author="$message->author_name" :agent="$message->isFromAgent()" :mine="! $message->isFromAgent()" :at="$message->created_at" wire:key="message-{{ $message->id }}">{{ $message->body }}</x-ticket.message>
        @endforeach
    </div>

    @if ($this->ticket->status === TicketStatus::Closed)
        <x-ui.notice tone="brand" icon="lock-closed">
            {{ __('This ticket is closed.') }}
            <x-ui.link :href="route('portal.tickets.create')" wire:navigate>{{ __('Ask a new question') }}</x-ui.link>
        </x-ui.notice>
    @else
        <form wire:submit="reply" class="space-y-4">
            <x-ui.textarea wire:model="body" :label="__('Your reply')" :hint="$this->ticket->status === TicketStatus::Resolved ? __('Replying will reopen this ticket.') : null" rows="4" required maxlength="10000" />
            <x-ui.button variant="primary" type="submit">{{ __('Send reply') }}</x-ui.button>
        </form>
    @endif
</section>
