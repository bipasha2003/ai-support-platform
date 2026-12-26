<?php

use App\Modules\Assist\Enums\DraftStatus;
use App\Modules\Assist\Enums\SuggestionStatus;
use App\Modules\Assist\Models\AiDraft;
use App\Modules\Assist\Models\ArticleSuggestion;
use App\Modules\Knowledge\Models\Article;
use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use App\Modules\Tickets\Enums\TicketStatus;
use App\Modules\Tickets\Models\Ticket;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Overview')] class extends Component {
    #[Computed]
    public function organization(): Organization
    {
        return app(CurrentOrganization::class)->get();
    }

    /** @return list<array{string, string, ?string}> */
    #[Computed]
    public function facts(): array
    {
        $since = now()->subDays(30);
        $answered = Ticket::query()->where('created_at', '>=', $since)->whereNotNull(['first_responded_at', 'first_response_due_at']);
        $total = $answered->clone()->count();
        $onTime = $answered->clone()->whereColumn('first_responded_at', '<=', 'first_response_due_at')->count();
        $drafts = AiDraft::query()->where('created_at', '>=', $since);

        return [
            [__('Unassigned'), (string) Ticket::query()->where('status', TicketStatus::Open)->whereNull('assigned_membership_id')->count(), null],
            [__('First replies on time'), $total === 0 ? __('No replies yet') : round($onTime / $total * 100).'%', $total === 0 ? null : __(':on of :total in 30 days', ['on' => $onTime, 'total' => $total])],
            [__('AI drafts sent'), (string) $drafts->clone()->where('status', DraftStatus::Approved)->count(), __(':count unchanged, in 30 days', ['count' => $drafts->clone()->where('status', DraftStatus::Approved)->where('was_edited', false)->count()])],
        ];
    }

    /** @return list<array{bool, string, string, string}> */
    #[Computed]
    public function steps(): array
    {
        return [
            [Article::query()->where('is_published', true)->exists(), __('Publish a help article'), __('The AI only answers from what you write here.'), route('articles.create')],
            [Membership::query()->count() > 1 || Invitation::query()->exists(), __('Invite your team'), __('Agents share one inbox.'), route('team.index')],
            [Ticket::query()->exists(), __('Send customers to your help page'), Str::after(route('portal.tickets.index'), '://'), route('portal.sign-in')],
        ];
    }

    /** Only admins can decide on suggested articles, so only they are told. */
    #[Computed]
    public function suggestions(): int
    {
        return auth()->user()->can('manageArticles', $this->organization)
            ? ArticleSuggestion::query()->where('status', SuggestionStatus::Ready)->count()
            : 0;
    }

    #[Computed]
    public function waiting(): int
    {
        return Ticket::query()->where('status', TicketStatus::Open)->count();
    }

    #[Computed]
    public function overdue(): int
    {
        return Ticket::query()->where('status', TicketStatus::Open)->whereNull('first_responded_at')->where('first_response_due_at', '<', now())->count();
    }
}; ?>

<section class="space-y-7">
    <x-ui.page-header :title="$this->organization->name" />

    <p class="flex flex-wrap items-center gap-x-3 gap-y-2 text-lg">
        @if ($this->waiting > 0) <span class="size-2.5 rounded-full bg-waiting" aria-hidden="true"></span> @endif
        {{ trans_choice('{0} No customer is waiting for a reply.|{1} 1 customer is waiting for a reply.|[2,*] :count customers are waiting for a reply.', $this->waiting) }}
        @if ($this->overdue > 0)
            <span class="text-bad">{{ trans_choice('{1} :count is past its deadline.|[2,*] :count are past their deadline.', $this->overdue) }}</span>
        @endif
        <x-ui.link :href="route('tickets.index')" class="text-base" wire:navigate>{{ __('Go to tickets') }}</x-ui.link>
    </p>

    <dl class="grid gap-x-10 gap-y-4 border-y border-line py-4 sm:grid-cols-3">
        @foreach ($this->facts as [$label, $value, $note])
            <div>
                <dt class="text-sm text-muted">{{ $label }}</dt>
                <dd class="text-lg font-semibold">{{ $value }}</dd>
                @if ($note) <dd class="text-sm text-muted">{{ $note }}</dd> @endif
            </div>
        @endforeach
    </dl>

    @if ($this->suggestions > 0)
        <x-ui.notice tone="brand" icon="light-bulb" class="max-w-2xl">
            {{ trans_choice('{1} Your team answered something the AI could not.|[2,*] Your team answered :count questions the AI could not.', $this->suggestions) }}
            <x-ui.link :href="route('articles.index')" wire:navigate>{{ __('Review the suggested articles') }}</x-ui.link>
        </x-ui.notice>
    @endif

    @if (in_array(false, array_column($this->steps, 0), true))
        <div class="max-w-2xl space-y-2">
            <x-ui.heading size="lg">{{ __('Finish setting up') }}</x-ui.heading>
            <ul class="divide-y divide-line border-y border-line">
                @foreach ($this->steps as [$done, $title, $text, $url])
                    <li class="flex items-center gap-3 py-2.5">
                        <flux:icon :name="$done ? 'check-circle' : 'minus-circle'" :variant="$done ? 'solid' : 'outline'" @class(['size-5 shrink-0', 'text-good' => $done, 'text-muted' => ! $done]) />
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ $title }} @if ($done) <span class="sr-only">{{ __('(done)') }}</span> @endif</p>
                            <p class="text-sm break-words text-muted">{{ $text }}</p>
                        </div>
                        @unless ($done)
                            <x-ui.button size="sm" :href="$url">{{ __('Start') }}</x-ui.button>
                        @endunless
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</section>
