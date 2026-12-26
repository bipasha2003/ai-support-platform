<?php

use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use App\Modules\Tickets\Enums\TicketPriority;
use App\Modules\Tickets\Enums\TicketStatus;
use App\Modules\Tickets\Models\Ticket;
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

<section class="space-y-6">
    <x-ui.page-header :title="__('Tickets')">
        {{ __('Customers ask questions at') }}
        <x-ui.link :href="route('portal.sign-in')" target="_blank">{{ Str::after(route('portal.tickets.index'), '://') }}</x-ui.link>
    </x-ui.page-header>

    <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-4 border-b border-line">
        <div class="flex max-w-full gap-1 overflow-x-auto" role="group" aria-label="{{ __('Filter by status') }}">
            @foreach ([...array_map(fn ($case) => [$case->value, $case->label(), $this->counts[$case->value] ?? 0], TicketStatus::cases()), ['all', __('All'), array_sum($this->counts)]] as [$value, $label, $count])
                <button type="button" wire:click="$set('status', '{{ $value }}')" aria-pressed="{{ $status === $value ? 'true' : 'false' }}" @class([
                    '-mb-px flex min-h-11 cursor-pointer items-center gap-2 border-b-3 px-3 font-medium whitespace-nowrap',
                    'border-brand text-brand' => $status === $value,
                    'border-transparent text-muted hover:text-ink' => $status !== $value,
                ])>
                    {{ $label }} <span class="tabular-nums">{{ $count }}</span>
                </button>
            @endforeach
        </div>

        <x-ui.select wire:model.live="assignee" :aria-label="__('Assigned to')" class="mb-3 w-full sm:w-48">
            <option value="anyone">{{ __('Everyone\'s tickets') }}</option>
            <option value="me">{{ __('My tickets') }}</option>
            <option value="nobody">{{ __('Unassigned') }}</option>
        </x-ui.select>
    </div>

    @if ($this->tickets->isEmpty())
        <x-ui.empty :title="$status === 'open' ? __('Nobody is waiting') : __('No tickets here')">
            {{ $status === 'open' ? __('New questions appear here on their own.') : __('Try another status or assignee.') }}
        </x-ui.empty>
    @else
        <ul class="grid gap-3">
            @foreach ($this->tickets as $ticket)
                <li wire:key="ticket-{{ $ticket->id }}">
                    <x-ticket.card :number="$ticket->number" :subject="$ticket->subject" :waiting="$ticket->status === TicketStatus::Open" :href="route('tickets.show', $ticket->number)">
                        {{ $ticket->customer->displayName() }}, {{ $ticket->last_message_at->diffForHumans() }}.
                        {{ $ticket->assignee ? __('Assigned to :name', ['name' => $ticket->assignee->user->name]) : __('Unassigned') }}
                        <x-slot:status>
                            <div class="flex flex-wrap gap-2">
                                @if ($ticket->priority === TicketPriority::High)
                                    <x-ui.badge tone="bad">{{ __('High priority') }}</x-ui.badge>
                                @endif
                                @if ($ticket->isAwaitingFirstReply())
                                    <x-ui.badge :tone="$ticket->first_response_due_at->isPast() ? 'bad' : 'neutral'">
                                        {{ $ticket->first_response_due_at->isPast() ? __('First reply overdue') : __('Reply due :when', ['when' => $ticket->first_response_due_at->diffForHumans()]) }}
                                    </x-ui.badge>
                                @endif
                                @if ($status === 'all')
                                    <x-ticket.status :status="$ticket->status" />
                                @endif
                            </div>
                        </x-slot:status>
                    </x-ticket.card>
                </li>
            @endforeach
        </ul>
        <x-ui.pager :paginator="$this->tickets" />
    @endif
</section>
