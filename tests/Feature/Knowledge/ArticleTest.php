<?php

use App\Models\User;
use App\Modules\Knowledge\Actions\SaveArticle;
use App\Modules\Knowledge\Contracts\ArticleSearch;
use App\Modules\Knowledge\Jobs\IndexArticle;
use App\Modules\Knowledge\Models\Article;
use App\Modules\Knowledge\Models\ArticleChunk;
use App\Modules\Knowledge\Support\ArticleSplitter;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use Illuminate\Support\Facades\Queue;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Prompts\EmbeddingsPrompt;
use Livewire\Livewire;

beforeEach(function () {
    fakeMeanings();

    $this->user = User::factory()->create();
    $this->company = Organization::factory()->withMember($this->user)->create();
    enterCompany($this->company);

    $this->write = fn (string $title, string $body, bool $publish = true) => app(SaveArticle::class)->handle(null, $title, $body, $publish);
    $this->titlesFor = fn (string $question) => array_column(app(ArticleSearch::class)->search($question), 'title');
});

test('a question finds the article about the same subject', function () {
    ($this->write)('Refund policy', 'You can get a refund within 15 days.');
    ($this->write)('Delivery times', 'Delivery takes 3 days.');

    expect(($this->titlesFor)('I want a refund'))->toBe(['Refund policy'])
        ->and(($this->titlesFor)('When is my delivery?'))->toBe(['Delivery times'])
        ->and(($this->titlesFor)('Do you sell gift cards?'))->toBe([]);
});

test('search never returns another company\'s articles', function () {
    $other = Organization::factory()->create();
    inCompany($other, fn () => ($this->write)('Their refund policy', 'Our secret refund rules.'));
    ($this->write)('Delivery times', 'Delivery takes 3 days.');

    expect(($this->titlesFor)('refund'))->toBe([]);
});

test('unpublished articles are not used', function () {
    $article = ($this->write)('Refund policy', 'You can get a refund.', publish: false);
    expect(($this->titlesFor)('refund'))->toBe([]);

    app(SaveArticle::class)->handle($article->id, $article->title, $article->body, publish: true);
    expect(($this->titlesFor)('refund'))->toBe(['Refund policy']);

    app(SaveArticle::class)->handle($article->id, $article->title, $article->body, publish: false);
    expect(($this->titlesFor)('refund'))->toBe([]);
});

test('old text is not used while an edit is being indexed', function () {
    $article = ($this->write)('Refund policy', 'You can get a refund within 15 days.');

    Queue::fake();
    app(SaveArticle::class)->handle($article->id, 'Refund policy', 'Refund rules changed.', publish: true);

    Queue::assertPushedOn('ai', IndexArticle::class);
    expect(($this->titlesFor)('refund'))->toBe([]);
});

test('an article that changes during indexing is not marked as ready', function () {
    $article = ($this->write)('Refund policy', 'First version about a refund.', publish: false);
    $article->update(['is_published' => true]);

    Embeddings::fake(function (EmbeddingsPrompt $prompt) use ($article) {
        Article::whereKey($article->id)->update(['content_hash' => 'changed']);

        return array_map(fn () => Embeddings::fakeEmbedding($prompt->dimensions), $prompt->inputs);
    });
    dispatch_sync(new IndexArticle($article->id));

    expect($article->refresh()->indexed_at)->toBeNull()->and(ArticleChunk::count())->toBe(0);
});

test('saving without changes does not call the AI again', function () {
    $article = ($this->write)('Refund policy', 'You can get a refund.');

    Queue::fake();
    app(SaveArticle::class)->handle($article->id, $article->title, $article->body, publish: true);

    Queue::assertNothingPushed();
});

test('articles are split between paragraphs without losing text', function () {
    $body = implode("\n\n", array_map(fn (int $n) => "Paragraph {$n}. ".str_repeat('word ', 60), range(1, 8)));
    $pieces = app(ArticleSplitter::class)->split($body);

    expect(count($pieces))->toBeGreaterThan(1)
        ->and(preg_replace('/\s+/', ' ', implode(' ', $pieces)))->toBe(trim(preg_replace('/\s+/', ' ', $body)))
        ->and(max(array_map(mb_strlen(...), $pieces)))->toBeLessThan(1000);
});

test('one very long paragraph is still split', function () {
    $pieces = app(ArticleSplitter::class)->split(str_repeat('word ', 1000));

    expect(max(array_map(mb_strlen(...), $pieces)))->toBeLessThanOrEqual(900);
});

test('staff can write and edit articles, on their own company\'s pages only', function () {
    Livewire::actingAs($this->user)->test('pages::knowledge.edit-article')
        ->set('title', 'Refund policy')->set('body', 'You can get a refund.')->call('save')->assertHasNoErrors();

    $article = Article::sole();
    $this->get(route('articles.index'))->assertOk()->assertSee('Refund policy')->assertSee('In use');
    $this->get(route('articles.edit', $article->id))->assertOk();

    $stranger = User::factory()->create();
    $other = Organization::factory()->withAdmin($stranger)->create();
    $this->actingAs($stranger)->get("/o/{$other->slug}/articles/{$article->id}")->assertNotFound();

});

test('only admins can delete articles', function () {
    $article = ($this->write)('Refund policy', 'You can get a refund.');
    $admin = User::factory()->create();
    Membership::create(['user_id' => $admin->id, 'role' => Role::Admin]);
    $pageAs = fn (User $user) => Livewire::actingAs($user)->test('pages::knowledge.edit-article', ['articleId' => $article->id]);

    $pageAs($this->user)->assertDontSee('Delete article')->call('delete')->assertForbidden();
    expect(Article::count())->toBe(1);

    $pageAs($admin)->assertSee('Delete article')->call('delete');
    expect(Article::count())->toBe(0)->and(ArticleChunk::count())->toBe(0);
});
