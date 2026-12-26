<?php

use App\Modules\Tickets\Models\Ticket;
use App\Modules\Tickets\Support\CurrentCustomer;
use Illuminate\Contracts\Pagination\Paginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Your tickets')] #[Layout('layouts::portal')] class extends Component {
    use WithPagination;

    #[Locked]
    public int $customerId;

    public function mount(CurrentCustomer $current): void
    {
        $this->customerId = $current->get()->id;
    }

    #[On('echo-private:customers.{customerId}.tickets,.ticket.changed')]
    #[On('live-updates-resumed')]
    public function refreshTickets(): void
    {
        // Livewire renders the page again after any action.
    }

    /** @return Paginator<int, Ticket> */
    #[Computed]
    public function tickets(): Paginator
    {
        return app(CurrentCustomer::class)->get()->tickets()->latest('last_message_at')->latest('id')->simplePaginate(15);
    }
}; ?>

<section class="space-y-8">
    <x-ui.page-header :title="__('Your tickets')">
        <x-slot:actions>
            <x-ui.button variant="primary" :href="route('portal.tickets.create')" wire:navigate>{{ __('Ask a question') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($this->tickets->isEmpty())
        <x-ui.empty :title="__('No questions yet')">
            {{ __('Ask a question and our reply will appear here. We also email you when we answer.') }}
        </x-ui.empty>
    @else
        <ul class="grid gap-3">
            @foreach ($this->tickets as $ticket)
                <li wire:key="ticket-{{ $ticket->id }}">
                    <x-ticket.card :number="$ticket->number" :subject="$ticket->subject" :href="route('portal.tickets.show', $ticket->number)">
                        {{ __('Updated :when', ['when' => $ticket->last_message_at->diffForHumans()]) }}
                        <x-slot:status><x-ticket.status :status="$ticket->status" for-customer /></x-slot:status>
                    </x-ticket.card>
                </li>
            @endforeach
        </ul>
        <x-ui.pager :paginator="$this->tickets" />
    @endif
</section>
