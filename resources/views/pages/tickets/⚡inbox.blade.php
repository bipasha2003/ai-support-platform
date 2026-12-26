<?php

use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use App\Modules\Tickets\Enums\AssignmentMode;
use App\Modules\Tickets\Enums\TicketPriority;
use App\Modules\Tickets\Enums\TicketStatus;
use App\Modules\Tickets\Models\Ticket;
use App\Modules\Tickets\Models\TicketSettings;
use Flux\Flux;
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

    public string $assignmentMode = '';

    #[Locked]
    public int $organizationId;

    public function mount(): void
    {
        $this->organizationId = $this->organization->id;
        $this->assignmentMode = TicketSettings::assignmentMode()->value;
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

    public function updatedAssignmentMode(string $value): void
    {
        $this->authorize('manageSettings', $this->organization);

        $mode = AssignmentMode::tryFrom($value) ?? abort(422);

        TicketSettings::query()->updateOrCreate([], ['assignment_mode' => $mode]);

        Flux::toast(variant: 'success', text: __('Setting saved.'));
    }

    #[Computed]
    public function organization(): Organization
    {
        return app(CurrentOrganization::class)->get();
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
            ->latest('last_message_at')
            ->latest('id')
            ->simplePaginate(20);
    }
}; ?>

<section class="space-y-6">
    <div>
        <flux:heading size="xl" level="1">{{ __('Tickets') }}</flux:heading>
        <flux:text>
            {{ __('Customers open tickets at') }}
            <flux:link :href="route('portal.sign-in')" target="_blank">{{ route('portal.tickets.index') }}</flux:link>
        </flux:text>
    </div>

    <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
        <flux:select wire:model.live="status" :label="__('Status')" class="sm:max-w-52">
            <flux:select.option value="all">{{ __('All') }}</flux:select.option>
            @foreach (TicketStatus::cases() as $option)
                <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="assignee" :label="__('Assigned to')" class="sm:max-w-52">
            <flux:select.option value="anyone">{{ __('Anyone') }}</flux:select.option>
            <flux:select.option value="me">{{ __('Me') }}</flux:select.option>
            <flux:select.option value="nobody">{{ __('Nobody') }}</flux:select.option>
        </flux:select>

        @can('manageSettings', $this->organization)
            <flux:select wire:model.live="assignmentMode" :label="__('New tickets')" class="sm:ms-auto sm:max-w-72">
                @foreach (AssignmentMode::cases() as $mode)
                    <flux:select.option value="{{ $mode->value }}">{{ $mode->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        @endcan
    </div>

    @if ($this->tickets->isEmpty())
        <flux:text>{{ __('No tickets match these filters.') }}</flux:text>
    @else
        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Ticket') }}</flux:table.column>
                <flux:table.column>{{ __('Status') }}</flux:table.column>
                <flux:table.column>{{ __('Assigned to') }}</flux:table.column>
                <flux:table.column>{{ __('Last message') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($this->tickets as $ticket)
                    <flux:table.row :key="$ticket->id">
                        <flux:table.cell class="max-w-md">
                            <a href="{{ route('tickets.show', $ticket->number) }}" class="block" wire:navigate>
                                <flux:heading class="truncate">{{ $ticket->subject }}</flux:heading>
                                <flux:text>
                                    #{{ $ticket->number }}, {{ $ticket->customer->displayName() }}@if ($ticket->priority === TicketPriority::High), <span class="font-medium text-red-600 dark:text-red-400">{{ __('high priority') }}</span>@endif
                                </flux:text>
                            </a>
                        </flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" :color="$ticket->status->color()">{{ $ticket->status->label() }}</flux:badge></flux:table.cell>
                        <flux:table.cell>{{ $ticket->assignee?->user->name ?? __('Nobody') }}</flux:table.cell>
                        <flux:table.cell>{{ $ticket->last_message_at->diffForHumans() }}</flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>

        @if ($this->tickets->hasPages())
            <flux:pagination :paginator="$this->tickets" />
        @endif
    @endif
</section>
