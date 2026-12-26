<?php

use App\Modules\Assist\Actions\ReviewSuggestion;
use App\Modules\Assist\Enums\SuggestionStatus;
use App\Modules\Assist\Exceptions\SuggestionUnavailable;
use App\Modules\Assist\Models\ArticleSuggestion;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component {
    /** The suggestion on screen, so a decision never applies to a different one. */
    #[Locked]
    public ?int $suggestionId = null;

    #[Validate('required|string|max:150')]
    public string $title = '';

    #[Validate('required|string|max:50000')]
    public string $body = '';

    #[Computed]
    public function organization(): Organization
    {
        return app(CurrentOrganization::class)->get();
    }

    #[Computed]
    public function waiting(): int
    {
        return ArticleSuggestion::query()->where('status', SuggestionStatus::Ready)->count();
    }

    #[Computed]
    public function suggestion(): ?ArticleSuggestion
    {
        return ArticleSuggestion::query()
            ->with(['ticket', 'question', 'reply'])
            ->where('status', SuggestionStatus::Ready)
            ->oldest('id')
            ->first();
    }

    public function publish(ReviewSuggestion $review): void
    {
        $this->validate();

        $this->decide(fn (Membership $me) => $review->publish($me, (int) $this->suggestionId, $this->title, $this->body), __('Article published. The AI can use it in a moment.'));
        $this->dispatch('article-published');
    }

    public function dismiss(ReviewSuggestion $review): void
    {
        $this->decide(fn (Membership $me) => $review->dismiss($me, (int) $this->suggestionId), __('Suggestion dismissed.'));
    }

    public function render()
    {
        $this->authorize('manageArticles', $this->organization);

        if ($this->suggestion?->id !== $this->suggestionId) {
            $this->suggestionId = $this->suggestion?->id;
            $this->title = (string) $this->suggestion?->title;
            $this->body = (string) $this->suggestion?->body;
        }

        return $this->view();
    }

    private function decide(Closure $decision, string $done): void
    {
        $this->authorize('manageArticles', $this->organization);

        try {
            $decision(Membership::query()->where('user_id', Auth::id())->firstOrFail());
            Flux::toast(variant: 'success', text: $done);
        } catch (SuggestionUnavailable $unavailable) {
            Flux::toast(variant: 'warning', text: $unavailable->getMessage());
        }

        unset($this->suggestion, $this->waiting);
    }
}; ?>

<div>
    @if ($this->suggestion)
        <x-ui.panel class="space-y-5 border-2 border-dashed border-brand!">
            <div>
                <x-ui.heading size="lg">{{ __('Teach the AI') }}</x-ui.heading>
                <x-ui.text>
                    {{ __('The AI could not answer this question, but your team did. Publish the answer so it can help next time.') }}
                    @if ($this->waiting > 1) {{ trans_choice(':count more is waiting.|:count more are waiting.', $this->waiting - 1) }} @endif
                </x-ui.text>
            </div>

            <details class="group rounded-md bg-paper" wire:key="source-{{ $suggestionId }}">
                <summary class="flex min-h-11 cursor-pointer items-center gap-2 px-3 font-medium">
                    <flux:icon name="chevron-right" variant="mini" class="size-4 transition-transform group-open:rotate-90" />
                    {{ __('From ticket :number: :subject', ['number' => $this->suggestion->ticket->number, 'subject' => $this->suggestion->ticket->subject]) }}
                </summary>
                <div class="space-y-3 px-3 pb-3">
                    <x-ticket.message :author="$this->suggestion->question->author_name">{{ $this->suggestion->question->body }}</x-ticket.message>
                    <x-ticket.message :author="$this->suggestion->reply->author_name" agent mine>{{ $this->suggestion->reply->body }}</x-ticket.message>
                </div>
            </details>

            <form wire:submit="publish" class="space-y-5">
                <x-ui.input wire:model="title" id="suggestion-title" :label="__('Title')" required maxlength="150" />
                <x-ui.textarea wire:model="body" id="suggestion-body" :label="__('Article')" :hint="__('Every customer can get this answer. Check that it is right for all of them.')" rows="5" required maxlength="50000" />
                <div class="flex flex-wrap gap-3">
                    <x-ui.button variant="primary" type="submit">{{ __('Publish article') }}</x-ui.button>
                    <x-ui.button variant="quiet" wire:click="dismiss">{{ __('Dismiss') }}</x-ui.button>
                </div>
            </form>
        </x-ui.panel>
    @endif
</div>
