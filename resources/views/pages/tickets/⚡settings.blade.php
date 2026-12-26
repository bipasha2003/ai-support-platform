<?php

use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use App\Modules\Tickets\Enums\AssignmentMode;
use App\Modules\Tickets\Models\TicketSettings;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Ticket settings')] class extends Component {
    /** Offered first-reply targets in minutes. Zero means no target. */
    public const array TARGETS = [0, 30, 60, 120, 240, 480, 1440];

    public string $assignmentMode = '';

    public int $firstResponseMinutes = 0;

    public function mount(): void
    {
        $this->authorize('manageSettings', $this->organization);

        $settings = TicketSettings::current();
        $this->assignmentMode = $settings->assignment_mode->value;
        $this->firstResponseMinutes = $settings->first_response_minutes ?? 0;
    }

    #[Computed]
    public function organization(): Organization
    {
        return app(CurrentOrganization::class)->get();
    }

    public function save(): void
    {
        $this->authorize('manageSettings', $this->organization);

        $this->validate([
            'assignmentMode' => ['required', Rule::enum(AssignmentMode::class)],
            'firstResponseMinutes' => ['required', Rule::in(self::TARGETS)],
        ]);

        TicketSettings::query()->updateOrCreate([], [
            'assignment_mode' => AssignmentMode::from($this->assignmentMode),
            'first_response_minutes' => $this->firstResponseMinutes ?: null,
        ]);

        Flux::toast(variant: 'success', text: __('Settings saved.'));
    }

    public function targetLabel(int $minutes): string
    {
        return match (true) {
            $minutes === 0 => __('No deadline'),
            $minutes < 60 => trans_choice(':count minute|:count minutes', $minutes),
            default => trans_choice(':count hour|:count hours', intdiv($minutes, 60)),
        };
    }
}; ?>

<section class="max-w-lg space-y-8">
    <x-ui.page-header :title="__('Ticket settings')" />

    <form wire:submit="save" class="space-y-6">
        <x-ui.select wire:model="assignmentMode" :label="__('When a new ticket arrives')">
            @foreach (AssignmentMode::cases() as $mode)
                <option value="{{ $mode->value }}">{{ $mode->label() }}</option>
            @endforeach
        </x-ui.select>

        <x-ui.select wire:model="firstResponseMinutes" :label="__('Send a first reply within')" :hint="__('Admins get an email when a ticket misses this. Applies to new tickets.')">
            @foreach (self::TARGETS as $minutes)
                <option value="{{ $minutes }}">{{ $this->targetLabel($minutes) }}</option>
            @endforeach
        </x-ui.select>

        <x-ui.button variant="primary" type="submit">{{ __('Save settings') }}</x-ui.button>
    </form>
</section>
