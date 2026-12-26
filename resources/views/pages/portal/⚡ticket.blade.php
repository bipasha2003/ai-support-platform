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

<section class="space-y-6">
    <div class="space-y-2">
        <flux:link :href="route('portal.tickets.index')" class="mb-3 inline-block text-sm" wire:navigate>{{ __('All tickets') }}</flux:link>
        <flux:heading size="xl" level="1" class="break-words">{{ $this->ticket->subject }}</flux:heading>
        <div class="flex items-center gap-3">
            <flux:text>#{{ $this->ticket->number }}</flux:text>
            <flux:badge size="sm" :color="$this->ticket->status->color()">{{ $this->ticket->status->customerLabel() }}</flux:badge>
        </div>
    </div>

    <div class="space-y-4" aria-live="polite">
        @foreach ($this->ticket->messages as $message)
            <x-ticket-message :$message :mine="! $message->isFromAgent()" wire:key="message-{{ $message->id }}" />
        @endforeach
    </div>

    @if ($this->ticket->status === TicketStatus::Closed)
        <flux:text>
            {{ __('This ticket is closed.') }}
            <flux:link :href="route('portal.tickets.create')" wire:navigate>{{ __('Open a new ticket') }}</flux:link>
        </flux:text>
    @else
        <form wire:submit="reply" class="space-y-4">
            <flux:textarea wire:model="body" :label="__('Your reply')" rows="4" required maxlength="10000" />
            @if ($this->ticket->status === TicketStatus::Resolved)
                <flux:text>{{ __('Replying will reopen this ticket.') }}</flux:text>
            @endif
            <flux:button variant="primary" type="submit">{{ __('Send reply') }}</flux:button>
        </form>
    @endif
</section>
