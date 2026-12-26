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

<section class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <flux:heading size="xl" level="1">{{ __('Your tickets') }}</flux:heading>
        <flux:button variant="primary" :href="route('portal.tickets.create')" wire:navigate>{{ __('New ticket') }}</flux:button>
    </div>

    @if ($this->tickets->isEmpty())
        <flux:text>{{ __('You have not asked us anything yet. Open a ticket and our team will reply here.') }}</flux:text>
    @else
        <ul class="divide-y divide-zinc-200 border-y border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
            @foreach ($this->tickets as $ticket)
                <li wire:key="ticket-{{ $ticket->id }}">
                    <a href="{{ route('portal.tickets.show', $ticket->number) }}" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-4" wire:navigate>
                        <div class="min-w-0">
                            <flux:heading class="truncate">{{ $ticket->subject }}</flux:heading>
                            <flux:text>#{{ $ticket->number }}, {{ __('updated :when', ['when' => $ticket->last_message_at->diffForHumans()]) }}</flux:text>
                        </div>
                        <flux:badge size="sm" :color="$ticket->status->color()">{{ $ticket->status->customerLabel() }}</flux:badge>
                    </a>
                </li>
            @endforeach
        </ul>

        @if ($this->tickets->hasPages())
            <flux:pagination :paginator="$this->tickets" />
        @endif
    @endif
</section>
