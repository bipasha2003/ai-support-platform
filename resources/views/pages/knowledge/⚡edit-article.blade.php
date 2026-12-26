<?php

use App\Modules\Knowledge\Actions\SaveArticle;
use App\Modules\Knowledge\Models\Article;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public ?int $articleId = null;

    #[Validate('required|string|max:150')]
    public string $title = '';

    #[Validate('required|string|max:50000')]
    public string $body = '';

    public bool $isPublished = true;

    public function mount(?int $articleId = null): void
    {
        if ($articleId === null) {
            return;
        }

        $article = Article::query()->findOrFail($articleId);

        $this->title = $article->title;
        $this->body = $article->body;
        $this->isPublished = $article->is_published;
    }

    public function save(SaveArticle $save): void
    {
        $this->validate();

        $save->handle($this->articleId, $this->title, $this->body, $this->isPublished);

        Flux::toast(variant: 'success', text: __('Article saved.'));
        $this->redirectRoute('articles.index', navigate: true);
    }

    #[Computed]
    public function organization(): Organization
    {
        return app(CurrentOrganization::class)->get();
    }

    public function delete(): void
    {
        $this->authorize('manageArticles', $this->organization);

        Article::query()->findOrFail($this->articleId)->delete();

        Flux::toast(variant: 'success', text: __('Article deleted.'));
        $this->redirectRoute('articles.index', navigate: true);
    }

    public function render()
    {
        return $this->view()->title($this->articleId ? __('Edit article') : __('Write an article'));
    }
}; ?>

<section class="max-w-2xl space-y-5">
    <x-ui.page-header :title="$articleId ? __('Edit article') : __('Write an article')" :back="route('articles.index')" :back-label="__('Help articles')" />

    <form wire:submit="save" class="space-y-4">
        <x-ui.input wire:model="title" :label="__('Title')" :placeholder="__('Returns and refunds')" required maxlength="150" />
        <x-ui.textarea wire:model="body" :label="__('Article')" :hint="__('Use short paragraphs with a blank line between them. Write facts the way you would tell a customer.')" rows="16" required maxlength="50000" />
        <x-ui.checkbox wire:model="isPublished" :label="__('Published, so the AI can use it in replies')" />

        <div class="flex flex-wrap justify-between gap-3">
            <x-ui.button variant="primary" type="submit">{{ __('Save article') }}</x-ui.button>
            @if ($articleId && auth()->user()->can('manageArticles', $this->organization))
                <x-ui.button variant="quiet" class="text-bad!" wire:click="delete" :wire:confirm="__('Delete this article? The AI will stop using it.')">{{ __('Delete article') }}</x-ui.button>
            @endif
        </div>
    </form>
</section>
