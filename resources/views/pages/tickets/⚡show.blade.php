<?php

use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Support\CurrentOrganization;
use App\Modules\Tickets\Actions\ReplyAsAgent;
use App\Modules\Tickets\Actions\UpdateTicket;
use App\Modules\Tickets\Enums\TicketPriority;
use App\Modules\Tickets\Enums\TicketStatus;
use App\Modules\Tickets\Exceptions\TicketRuleViolation;
use App\Modules\Tickets\Models\Ticket;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public int $number;

    #[Locked]
    public int $organizationId;

    /** The newest message on screen, used to notice replies that arrive while writing. */
    #[Locked]
    public int $lastSeenMessageId = 0;

    #[Validate('required|string|max:10000')]
    public string $body = '';

    public function mount(CurrentOrganization $current): void
    {
        $this->organizationId = $current->id();
    }

    /** @param array{number?: int} $event */
    #[On('echo-private:organizations.{organizationId}.tickets,.ticket.changed')]
    public function ticketChanged(array $event): void
    {
        if (($event['number'] ?? null) !== $this->number) {
            $this->skipRender();

            return;
        }

        $this->showNewMessages();
    }

    #[On('live-updates-resumed')]
    public function showNewMessages(): void
    {
        $newest = $this->ticket->messages->last();

        // The message appears above the reply box, so point it out to someone who is typing.
        if ($newest->id > $this->lastSeenMessageId && $newest->membership_id !== $this->me()->id) {
            Flux::toast(text: __('New message from :name', ['name' => $newest->author_name]));
        }
    }

    #[Computed]
    public function ticket(): Ticket
    {
        return Ticket::query()
            ->with([
                'customer',
                'assignee.user',
                'messages' => fn ($query) => $query->oldest('id'),
                'events' => fn ($query) => $query->latest('id'),
            ])
            ->where('number', $this->number)
            ->firstOrFail();
    }

    /** @return Collection<int, Membership> */
    #[Computed]
    public function team(): Collection
    {
        return Membership::query()->with('user')->oldest('id')->get();
    }

    public function reply(ReplyAsAgent $reply, bool $resolve = false): void
    {
        $this->validate();

        try {
            $reply->handle($this->me(), $this->ticket->id, $this->body, $this->lastSeenMessageId, $resolve);
            $this->reset('body');
        } catch (TicketRuleViolation $violation) {
            $this->addError('body', $violation->getMessage());
        }

        unset($this->ticket);
    }

    public function changeStatus(string $status, UpdateTicket $update): void
    {
        $next = TicketStatus::tryFrom($status) ?? abort(422);

        try {
            $update->status($this->ticket->id, $next, $this->me()->user->name);
        } catch (TicketRuleViolation $violation) {
            Flux::toast(variant: 'danger', text: $violation->getMessage());
        }

        unset($this->ticket);
    }

    public function changePriority(string $priority, UpdateTicket $update): void
    {
        $update->priority($this->ticket->id, TicketPriority::tryFrom($priority) ?? abort(422), $this->me()->user->name);

        unset($this->ticket);
    }

    public function assign(?int $membershipId, UpdateTicket $update): void
    {
        $update->assignee($this->ticket->id, $membershipId, $this->me()->user->name);

        unset($this->ticket);
    }

    public function render()
    {
        $this->lastSeenMessageId = $this->ticket->messages->last()->id;

        return $this->view()->title("#{$this->number} {$this->ticket->subject}");
    }

    private function me(): Membership
    {
        return Membership::query()->where('user_id', Auth::id())->firstOrFail();
    }
}; ?>

<section class="space-y-6">
    <div class="space-y-2">
        <flux:link :href="route('tickets.index')" class="mb-3 inline-block text-sm" wire:navigate>{{ __('All tickets') }}</flux:link>
        <flux:heading size="xl" level="1" class="break-words">{{ $this->ticket->subject }}</flux:heading>
        <flux:text>#{{ $this->ticket->number }}, {{ $this->ticket->customer->displayName() }} ({{ $this->ticket->customer->email }})</flux:text>
    </div>

    <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_16rem]">
        <div class="space-y-4">
            @foreach ($this->ticket->messages as $message)
                <x-ticket-message :$message :mine="$message->isFromAgent()" wire:key="message-{{ $message->id }}" />
            @endforeach

            @if ($this->ticket->status === TicketStatus::Closed)
                <flux:text>{{ __('This ticket is closed. The customer can open a new one.') }}</flux:text>
            @else
                <form wire:submit="reply" class="space-y-4 pt-4">
                    <flux:textarea wire:model="body" :label="__('Reply to :name', ['name' => $this->ticket->customer->displayName()])" rows="5" required maxlength="10000" />
                    <div class="flex flex-wrap gap-3">
                        <flux:button variant="primary" type="submit">{{ __('Send reply') }}</flux:button>
                        @if ($this->ticket->status !== TicketStatus::Resolved)
                            <flux:button type="button" wire:click="reply(true)">{{ __('Send and resolve') }}</flux:button>
                        @endif
                    </div>
                </form>
            @endif
        </div>

        <aside class="space-y-6">
            <div class="space-y-2">
                <flux:heading>{{ __('Status') }}</flux:heading>
                <flux:dropdown>
                    <flux:button size="sm" icon:trailing="chevron-down" :disabled="$this->ticket->status->nextStatuses() === []">{{ $this->ticket->status->label() }}</flux:button>
                    <flux:menu>
                        @foreach ($this->ticket->status->nextStatuses() as $next)
                            <flux:menu.item wire:click="changeStatus('{{ $next->value }}')">{{ $next->label() }}</flux:menu.item>
                        @endforeach
                    </flux:menu>
                </flux:dropdown>
            </div>

            <div class="space-y-2">
                <flux:heading>{{ __('Assigned to') }}</flux:heading>
                <flux:dropdown>
                    <flux:button size="sm" icon:trailing="chevron-down">{{ $this->ticket->assignee?->user->name ?? __('Nobody') }}</flux:button>
                    <flux:menu>
                        @foreach ($this->team as $member)
                            <flux:menu.item wire:click="assign({{ $member->id }})">{{ $member->user->name }}</flux:menu.item>
                        @endforeach
                        @if ($this->ticket->assignee)
                            <flux:menu.separator />
                            <flux:menu.item wire:click="assign(null)">{{ __('Nobody') }}</flux:menu.item>
                        @endif
                    </flux:menu>
                </flux:dropdown>
            </div>

            <div class="space-y-2">
                <flux:heading>{{ __('Priority') }}</flux:heading>
                <flux:dropdown>
                    <flux:button size="sm" icon:trailing="chevron-down">{{ $this->ticket->priority->label() }}</flux:button>
                    <flux:menu>
                        @foreach (TicketPriority::cases() as $priority)
                            <flux:menu.item wire:click="changePriority('{{ $priority->value }}')">{{ $priority->label() }}</flux:menu.item>
                        @endforeach
                    </flux:menu>
                </flux:dropdown>
            </div>

            <div class="space-y-2">
                <flux:heading>{{ __('History') }}</flux:heading>
                <ol class="space-y-3">
                    @foreach ($this->ticket->events as $event)
                        <li wire:key="event-{{ $event->id }}">
                            <flux:text class="text-zinc-800 dark:text-zinc-200">{{ $event->description() }}</flux:text>
                            <flux:text size="sm">{{ $event->created_at->diffForHumans() }}</flux:text>
                        </li>
                    @endforeach
                </ol>
            </div>
        </aside>
    </div>
</section>
