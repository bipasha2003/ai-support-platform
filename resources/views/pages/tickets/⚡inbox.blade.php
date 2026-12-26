<?php

use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use App\Modules\Tickets\Enums\TicketPriority;
use App\Modules\Tickets\Enums\TicketStatus;
use App\Modules\Tickets\Models\Ticket;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Tickets')] class extends Component {
    use WithPagination;

    #[Url]
    public string $status = 'open';

    #[Url]
    public string $assignee = 'anyone';

    #[Locked]
    public int $organizationId;

    public function mount(): void
    {
        $this->organizationId = $this->organization->id;
    }

    #[On('echo-private:organizations.{organizationId}.tickets,.ticket.changed')]
    #[On('live-updates-resumed')]
    public function refreshTickets(): void
    {
        // Livewire renders the page again after any action.
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'assignee'], true)) {
            $this->resetPage();
        }
    }

    #[Computed]
    public function organization(): Organization
    {
        return app(CurrentOrganization::class)->get();
    }

    /** @return array<string, int> */
    #[Computed]
    public function counts(): array
    {
        return Ticket::query()->groupBy('status')->selectRaw('status, count(*) as total')->pluck('total', 'status')->all();
    }

    /** @return Paginator<int, Ticket> */
    #[Computed]
    public function tickets(): Paginator
    {
        $status = TicketStatus::tryFrom($this->status);

        return Ticket::query()
            ->with(['customer', 'assignee.user'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($this->assignee === 'me', fn ($query) => $query->where(
                'assigned_membership_id',
                Membership::query()->where('user_id', Auth::id())->value('id'),
            ))
            ->when($this->assignee === 'nobody', fn ($query) => $query->whereNull('assigned_membership_id'))
            // The customer who has waited longest comes first. Finished tickets show the newest first.
            ->orderBy('last_message_at', $status === TicketStatus::Open ? 'asc' : 'desc')
            ->orderBy('id', $status === TicketStatus::Open ? 'asc' : 'desc')
            ->simplePaginate(20);
    }
}; ?>

<section class="space-y-4">
    <x-ui.page-header :title="__('Tickets')">
        <x-slot:actions>
            <x-ui.button size="sm" :href="route('portal.sign-in')" target="_blank" icon="arrow-top-right-on-square">{{ __('Open customer page') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div>
        <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 border-b border-line">
            <div class="flex max-w-full gap-5 overflow-x-auto" role="group" aria-label="{{ __('Filter by status') }}">
                @foreach ([...array_map(fn ($case) => [$case->value, $case->label(), $this->counts[$case->value] ?? 0], TicketStatus::cases()), ['all', __('All'), array_sum($this->counts)]] as [$value, $label, $count])
                    <button type="button" wire:click="$set('status', '{{ $value }}')" aria-pressed="{{ $status === $value ? 'true' : 'false' }}" @class([
                        '-mb-px flex min-h-10 cursor-pointer items-center gap-1.5 border-b-2 whitespace-nowrap max-sm:min-h-11',
                        'border-ink font-medium' => $status === $value,
                        'border-transparent text-muted hover:text-ink' => $status !== $value,
                    ])>
                        {{ $label }} <span class="text-sm text-muted tabular-nums">{{ $count }}</span>
                    </button>
                @endforeach
            </div>

            <x-ui.select wire:model.live="assignee" :aria-label="__('Assigned to')" class="mb-1.5 w-full sm:w-40">
                <option value="anyone">{{ __('Everyone') }}</option>
                <option value="me">{{ __('My tickets') }}</option>
                <option value="nobody">{{ __('Unassigned') }}</option>
            </x-ui.select>
        </div>

        @if ($this->tickets->isEmpty())
            <x-ui.empty :title="$status === 'open' ? __('No open tickets') : __('No tickets here')" class="border-t-0">
                {{ $status === 'open' ? __('New questions appear here on their own.') : __('Try another status or assignee.') }}
            </x-ui.empty>
        @else
            <ul class="divide-y divide-line border-b border-line">
                @foreach ($this->tickets as $ticket)
                    <x-ticket.row wire:key="ticket-{{ $ticket->id }}" :number="$ticket->number" :subject="$ticket->subject" :waiting="$ticket->status === TicketStatus::Open" :href="route('tickets.show', $ticket->number)">
                        {{ $ticket->customer->displayName() }}
                        <x-slot:status>
                            @if ($ticket->priority === TicketPriority::High)
                                <x-ui.badge tone="bad">{{ __('High priority') }}</x-ui.badge>
                            @endif
                            @if ($ticket->isAwaitingFirstReply())
                                @if ($ticket->first_response_due_at->isPast())
                                    <x-ui.badge tone="bad">{{ __('First reply overdue') }}</x-ui.badge>
                                @else
                                    <span>{{ __('Reply due :when', ['when' => $ticket->first_response_due_at->diffForHumans(['options' => CarbonInterface::ROUND])]) }}</span>
                                @endif
                            @endif
                            @if ($status === 'all')
                                <x-ticket.status :status="$ticket->status" />
                            @endif
                            <span class="sm:w-28 sm:truncate">{{ $ticket->assignee?->user->name ?? __('Unassigned') }}</span>
                            <span class="sm:w-24 sm:text-end">{{ $ticket->last_message_at->diffForHumans(short: true) }}</span>
                        </x-slot:status>
                    </x-ticket.row>
                @endforeach
            </ul>
        @endif
    </div>

    <x-ui.pager :paginator="$this->tickets" />
</section>
