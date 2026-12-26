<?php

use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Support\CurrentOrganization;
use App\Modules\Tickets\Actions\ReplyAsAgent;
use App\Modules\Tickets\Actions\UpdateTicket;
use App\Modules\Tickets\Enums\TicketPriority;
use App\Modules\Tickets\Enums\TicketStatus;
use App\Modules\Tickets\Exceptions\TicketRuleViolation;
use App\Modules\Tickets\Models\Ticket;
use Carbon\CarbonInterface;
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

    #[On('draft-sent')]
    public function refreshTicket(): void
    {
        unset($this->ticket);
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

<section class="space-y-5">
    <x-ui.page-header :title="$this->ticket->subject" :back="route('tickets.index')" :back-label="__('Tickets')">
        #{{ $this->ticket->number }} {{ $this->ticket->customer->displayName() }}, <span class="break-all">{{ $this->ticket->customer->email }}</span>
    </x-ui.page-header>

    <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_14rem]">
        <div class="space-y-6">
            <div class="divide-y divide-line border-y border-line">
                @foreach ($this->ticket->messages as $message)
                    <x-ticket.message :author="$message->author_name" :agent="$message->isFromAgent()" :at="$message->created_at" wire:key="message-{{ $message->id }}">{{ $message->body }}</x-ticket.message>
                @endforeach
            </div>

            @if ($this->ticket->status === TicketStatus::Closed)
                <x-ui.notice tone="brand" icon="lock-closed">{{ __('This ticket is closed. The customer can ask a new question.') }}</x-ui.notice>
            @else
                <livewire:pages::assist.draft-panel :ticket-id="$this->ticket->id" wire:key="draft-panel" />

                <form wire:submit="reply" class="space-y-4">
                    <x-ui.textarea wire:model="body" :label="__('Write a reply')" rows="5" required maxlength="10000" />
                    <div class="flex flex-wrap gap-3">
                        <x-ui.button variant="primary" type="submit">{{ __('Send reply') }}</x-ui.button>
                        @if ($this->ticket->status !== TicketStatus::Resolved)
                            <x-ui.button wire:click="reply(true)">{{ __('Send and resolve') }}</x-ui.button>
                        @endif
                    </div>
                </form>
            @endif
        </div>

        <aside class="space-y-4 lg:border-s lg:border-line lg:ps-6" aria-label="{{ __('Ticket details') }}">
            <div class="grid gap-1.5">
                <h2 class="text-sm text-muted">{{ __('Status') }}</h2>
                @if ($this->ticket->status->nextStatuses() === [])
                    <div><x-ticket.status :status="$this->ticket->status" /></div>
                @else
                    <x-ui.menu :label="__('Change status')">
                        <x-slot:trigger>
                            <x-ui.button size="sm">{{ $this->ticket->status->label() }} <flux:icon name="chevron-down" variant="micro" class="size-3.5 text-muted" /></x-ui.button>
                        </x-slot:trigger>
                        @foreach ($this->ticket->status->nextStatuses() as $next)
                            <x-ui.menu-item wire:click="changeStatus('{{ $next->value }}')">{{ $next->label() }}</x-ui.menu-item>
                        @endforeach
                    </x-ui.menu>
                @endif
            </div>

            @if ($this->ticket->isAwaitingFirstReply())
                <div class="grid gap-1.5">
                    <h2 class="text-sm text-muted">{{ __('First reply') }}</h2>
                    <div>
                        <x-ui.badge :tone="$this->ticket->first_response_due_at->isPast() ? 'bad' : 'neutral'">
                            {{ $this->ticket->first_response_due_at->isPast() ? __('Overdue') : __('Due :when', ['when' => $this->ticket->first_response_due_at->diffForHumans(['options' => CarbonInterface::ROUND])]) }}
                        </x-ui.badge>
                    </div>
                </div>
            @endif

            <div class="grid gap-1.5">
                <h2 class="text-sm text-muted">{{ __('Assigned to') }}</h2>
                <x-ui.menu :label="__('Assign ticket')">
                    <x-slot:trigger>
                        <x-ui.button size="sm">{{ $this->ticket->assignee?->user->name ?? __('Nobody') }} <flux:icon name="chevron-down" variant="micro" class="size-3.5 text-muted" /></x-ui.button>
                    </x-slot:trigger>
                    @foreach ($this->team as $member)
                        <x-ui.menu-item wire:click="assign({{ $member->id }})">{{ $member->user->name }}</x-ui.menu-item>
                    @endforeach
                    @if ($this->ticket->assignee)
                        <x-ui.menu-item wire:click="assign(null)">{{ __('Nobody') }}</x-ui.menu-item>
                    @endif
                </x-ui.menu>
            </div>

            <div class="grid gap-1.5">
                <h2 class="text-sm text-muted">{{ __('Priority') }}</h2>
                <x-ui.menu :label="__('Change priority')">
                    <x-slot:trigger>
                        <x-ui.button size="sm">{{ $this->ticket->priority->label() }} <flux:icon name="chevron-down" variant="micro" class="size-3.5 text-muted" /></x-ui.button>
                    </x-slot:trigger>
                    @foreach (TicketPriority::cases() as $priority)
                        <x-ui.menu-item wire:click="changePriority('{{ $priority->value }}')">{{ $priority->label() }}</x-ui.menu-item>
                    @endforeach
                </x-ui.menu>
            </div>

            <div class="grid gap-3">
                <h2 class="text-sm text-muted">{{ __('History') }}</h2>
                <ol class="grid gap-2.5 text-sm">
                    @foreach ($this->ticket->events as $event)
                        <li wire:key="event-{{ $event->id }}">
                            {{ $event->description() }}
                            <span class="block text-muted">{{ $event->created_at->diffForHumans() }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </aside>
    </div>
</section>
