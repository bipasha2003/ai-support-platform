<?php

use App\Modules\Knowledge\Contracts\ArticleMatch;
use App\Modules\Knowledge\Contracts\ArticleSearch;
use App\Modules\Knowledge\Models\Article;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Illuminate\Contracts\Pagination\Paginator;
use Laravel\Ai\Exceptions\AiException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Help articles')] class extends Component {
    use WithPagination;

    #[Validate('required|string|max:500')]
    public string $question = '';

    /** @var list<array{articleId: int, title: string, excerpt: string, similarity: float}>|null */
    public ?array $matches = null;

    /** @return Paginator<int, Article> */
    #[Computed]
    public function articles(): Paginator
    {
        return Article::query()->select(['id', 'organization_id', 'title', 'is_published', 'indexed_at', 'updated_at'])->orderBy('title')->simplePaginate(30);
    }

    #[Computed]
    public function organization(): Organization
    {
        return app(CurrentOrganization::class)->get();
    }

    #[On('article-published')]
    public function refreshArticles(): void
    {
        unset($this->articles);
    }

    public function search(ArticleSearch $search): void
    {
        $this->validate();

        try {
            $this->matches = array_map(fn (ArticleMatch $match) => (array) $match, $search->search($this->question));
        } catch (AiException|\Illuminate\Http\Client\HttpClientException $exception) {
            report($exception);
            $this->addError('question', __('The AI could not be reached. Try again in a moment.'));
        }
    }
}; ?>

<section class="space-y-8" @if ($this->articles->contains(fn ($article) => $article->is_published && $article->indexed_at === null)) wire:poll.3s @endif>
    <x-ui.page-header :title="__('Help articles')">
        {{ __('The AI answers customers from published articles, and from nothing else.') }}
        <x-slot:actions>
            <x-ui.button variant="primary" :href="route('articles.create')" wire:navigate>{{ __('Write an article') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @can('manageArticles', $this->organization)
        <livewire:pages::assist.article-suggestions />
    @endcan

    @if ($this->articles->isEmpty())
        <x-ui.empty :title="__('No articles yet')">
            {{ __('Start with the question customers ask most, such as your refund policy.') }}
        </x-ui.empty>
    @else
        <ul class="divide-y divide-line border-y border-line">
            @foreach ($this->articles as $article)
                <li wire:key="article-{{ $article->id }}" class="relative flex items-center gap-4 px-1 py-3 hover:bg-brand-soft">
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('articles.edit', $article->id) }}" class="block truncate text-lg font-semibold after:absolute after:inset-0" wire:navigate>{{ $article->title }}</a>
                        <p class="text-sm text-muted">{{ __('Changed :when', ['when' => $article->updated_at->diffForHumans()]) }}</p>
                    </div>
                    @if (! $article->is_published)
                        <x-ui.badge>{{ __('Not published') }}</x-ui.badge>
                    @elseif ($article->indexed_at === null)
                        <x-ui.badge tone="warn">{{ __('Getting ready') }}</x-ui.badge>
                    @else
                        <x-ui.badge tone="good">{{ __('In use') }}</x-ui.badge>
                    @endif
                </li>
            @endforeach
        </ul>
        <x-ui.pager :paginator="$this->articles" />

        <x-ui.panel class="space-y-5">
            <div>
                <x-ui.heading size="lg">{{ __('Test a question') }}</x-ui.heading>
                <x-ui.text>{{ __('See which articles the AI would use.') }}</x-ui.text>
            </div>
            <form wire:submit="search" class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-start">
                <x-ui.input wire:model="question" :aria-label="__('Question')" :placeholder="__('My shoes are too small, what can I do?')" required maxlength="500" />
                <x-ui.button type="submit">{{ __('Find articles') }}</x-ui.button>
            </form>
            @if ($matches === [])
                <x-ui.text>{{ __('No article is close enough. The AI would leave this question to your team.') }}</x-ui.text>
            @elseif ($matches)
                <ol class="grid gap-3">
                    @foreach ($matches as $match)
                        <li class="rounded-md bg-paper p-4">
                            <div class="flex flex-wrap items-baseline justify-between gap-x-4">
                                <x-ui.link :href="route('articles.edit', $match['articleId'])" class="font-semibold" wire:navigate>{{ $match['title'] }}</x-ui.link>
                                <span class="text-sm text-muted">{{ __(':percent% alike', ['percent' => round($match['similarity'] * 100)]) }}</span>
                            </div>
                            <p class="mt-1 line-clamp-3 text-sm text-muted">{{ $match['excerpt'] }}</p>
                        </li>
                    @endforeach
                </ol>
            @endif
        </x-ui.panel>
    @endif
</section>
