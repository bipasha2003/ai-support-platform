<?php

use App\Modules\Assist\Actions\RequestDraft;
use App\Modules\Assist\Actions\ReviewDraft;
use App\Modules\Assist\Enums\DraftStatus;
use App\Modules\Assist\Exceptions\DraftUnavailable;
use App\Modules\Assist\Models\AiDraft;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Support\CurrentOrganization;
use App\Modules\Tickets\Exceptions\TicketRuleViolation;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public int $ticketId;

    #[Locked]
    public int $organizationId;

    /** The draft whose text is in the box, so a new draft replaces it but a refresh does not. */
    #[Locked]
    public ?string $loaded = null;

    public string $body = '';

    public function mount(CurrentOrganization $current): void
    {
        $this->organizationId = $current->id();
    }

    /** @param array{ticketId?: int} $event */
    #[On('echo-private:organizations.{organizationId}.tickets,.draft.changed')]
    public function draftChanged(array $event): void
    {
        if (($event['ticketId'] ?? null) !== $this->ticketId) {
            $this->skipRender();
        }
    }

    #[On('echo-private:organizations.{organizationId}.tickets,.ticket.changed')]
    #[On('live-updates-resumed')]
    public function refreshDraft(): void
    {
        // Livewire renders the panel again after any action.
    }

    #[Computed]
    public function draft(): ?AiDraft
    {
        return AiDraft::query()->with('sources')->where('ticket_id', $this->ticketId)->latest('id')->first();
    }

    public function send(ReviewDraft $review): void
    {
        $this->validate(['body' => 'required|string|max:10000']);

        try {
            $review->approve($this->me(), $this->draft->id, $this->body);
            $this->dispatch('draft-sent');
        } catch (DraftUnavailable|TicketRuleViolation $violation) {
            $this->addError('body', $violation->getMessage());
        }

        unset($this->draft);
    }

    public function dismiss(ReviewDraft $review): void
    {
        rescue(fn () => $review->dismiss($this->me(), $this->draft->id), report: false);

        unset($this->draft);
    }

    public function retry(RequestDraft $request): void
    {
        $request->retry($this->draft->id);

        unset($this->draft);
    }

    public function render()
    {
        $key = $this->draft?->status === DraftStatus::Ready ? $this->draft->id.':'.$this->draft->updated_at : null;

        if ($key !== null && $key !== $this->loaded) {
            $this->loaded = $key;
            $this->body = (string) $this->draft->body;
        }

        return $this->view();
    }

    private function me(): Membership
    {
        return Membership::query()->where('user_id', Auth::id())->firstOrFail();
    }
}; ?>

<div aria-live="polite">
    @switch($this->draft?->status)
        @case(DraftStatus::Queued)
            <x-ui.panel class="flex items-center gap-3 text-muted">
                <flux:icon.loading class="size-5 motion-reduce:animate-none" />
                {{ __('Looking through your help articles for an answer') }}
            </x-ui.panel>
            @break

        @case(DraftStatus::Ready)
            <x-ui.panel class="space-y-5 border-2 border-dashed border-brand!">
                <div>
                    <x-ui.heading size="lg">{{ __('Suggested reply') }}</x-ui.heading>
                    <x-ui.text size="sm">{{ __('Written by AI. The customer sees nothing until you send it.') }}</x-ui.text>
                </div>

                <x-ui.textarea wire:model="body" id="draft-body" :aria-label="__('Suggested reply')" rows="6" maxlength="10000" />

                <div class="space-y-2">
                    <x-ui.heading level="3">{{ __('Based on') }}</x-ui.heading>
                    @foreach ($this->draft->sources->unique('article_id') as $source)
                        <details wire:key="source-{{ $source->id }}" class="group rounded-md bg-paper">
                            <summary class="flex min-h-11 cursor-pointer items-center gap-2 px-3 font-medium">
                                <flux:icon name="chevron-right" variant="mini" class="size-4 transition-transform group-open:rotate-90" />
                                {{ $source->title }}
                            </summary>
                            <p class="px-3 pb-3 text-sm leading-relaxed whitespace-pre-wrap text-muted">{{ $source->excerpt }}</p>
                        </details>
                    @endforeach
                </div>

                <div class="flex flex-wrap gap-3">
                    <x-ui.button variant="primary" wire:click="send">{{ __('Send this reply') }}</x-ui.button>
                    <x-ui.button variant="quiet" wire:click="dismiss">{{ __('Dismiss') }}</x-ui.button>
                </div>
            </x-ui.panel>
            @break

        @case(DraftStatus::NoAnswer)
            <x-ui.panel class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="font-semibold">{{ __('Your help articles do not cover this') }}</p>
                    <x-ui.text size="sm">{{ __('Reply yourself, or add an article so the next customer gets a suggestion.') }}</x-ui.text>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button size="sm" :href="route('articles.create')" wire:navigate>{{ __('Write an article') }}</x-ui.button>
                    <x-ui.button size="sm" variant="quiet" wire:click="retry">{{ __('Try again') }}</x-ui.button>
                </div>
            </x-ui.panel>
            @break

        @case(DraftStatus::Failed)
            <x-ui.panel class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="font-semibold">{{ __('The AI could not be reached') }}</p>
                    <x-ui.text size="sm">{{ __('You can still reply below.') }}</x-ui.text>
                </div>
                <x-ui.button size="sm" wire:click="retry">{{ __('Try again') }}</x-ui.button>
            </x-ui.panel>
            @break
    @endswitch
</div>
