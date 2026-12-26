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

<section class="space-y-10">
    <x-ui.page-header :title="$this->organization->name" />

    <article class="ticket max-w-2xl [--stub-width:9rem]">
        <div class="ticket-stub py-8 text-7xl!" @if ($this->waiting > 0) data-waiting @endif>{{ $this->waiting }}</div>
        <div class="flex flex-col justify-center gap-4 p-6 ps-8">
            <div>
                <x-ui.heading size="lg">{{ trans_choice('{0} Nobody is waiting|{1} customer is waiting for a reply|[2,*] customers are waiting for a reply', $this->waiting) }}</x-ui.heading>
                @if ($this->overdue > 0)
                    <p class="font-medium text-bad">{{ trans_choice('{1} :count is past its first-reply deadline|[2,*] :count are past their first-reply deadline', $this->overdue) }}</p>
                @endif
            </div>
            <div><x-ui.button variant="primary" :href="route('tickets.index')" wire:navigate>{{ __('Open tickets') }}</x-ui.button></div>
        </div>
    </article>

    <dl class="grid gap-x-10 gap-y-6 border-t border-line pt-6 sm:grid-cols-3">
        @foreach ($this->facts as [$label, $value, $note])
            <div>
                <dt class="text-muted">{{ $label }}</dt>
                <dd class="text-xl font-semibold">{{ $value }}</dd>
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
        <div class="max-w-2xl space-y-4">
            <x-ui.heading size="lg">{{ __('Finish setting up') }}</x-ui.heading>
            <ul class="divide-y divide-line border-y border-line">
                @foreach ($this->steps as [$done, $title, $text, $url])
                    <li class="flex items-center gap-4 py-3">
                        <flux:icon :name="$done ? 'check-circle' : 'minus-circle'" :variant="$done ? 'solid' : 'outline'" @class(['size-6 shrink-0', 'text-good' => $done, 'text-muted' => ! $done]) />
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">{{ $title }} @if ($done) <span class="sr-only">{{ __('(done)') }}</span> @endif</p>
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
