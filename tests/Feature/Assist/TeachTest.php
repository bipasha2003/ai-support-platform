<?php

use App\Models\User;
use App\Modules\Assist\Actions\ReviewSuggestion;
use App\Modules\Assist\Actions\SuggestArticle;
use App\Modules\Assist\Agents\ArticleDrafter;
use App\Modules\Assist\Agents\ReplyDrafter;
use App\Modules\Assist\Enums\DraftStatus;
use App\Modules\Assist\Enums\SuggestionStatus;
use App\Modules\Assist\Exceptions\SuggestionUnavailable;
use App\Modules\Assist\Jobs\DraftArticle;
use App\Modules\Assist\Models\AiDraft;
use App\Modules\Assist\Models\ArticleSuggestion;
use App\Modules\Knowledge\Actions\SaveArticle;
use App\Modules\Knowledge\Models\Article;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tickets\Actions\OpenTicket;
use App\Modules\Tickets\Actions\ReplyAsAgent;
use App\Modules\Tickets\Models\Customer;
use App\Modules\Tickets\Models\Ticket;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    Mail::fake();
    fakeMeanings();
    ReplyDrafter::fake(fn () => ['reply' => 'Gift cards start at 500 rupees.', 'can_answer' => true]);
    ArticleDrafter::fake(fn () => ['title' => 'Gift cards', 'body' => 'Gift cards start at 500 rupees.', 'is_general' => true]);

    $this->admin = User::factory()->create();
    $this->agent = User::factory()->create(['name' => 'Arjun']);
    $this->company = Organization::factory()->withAdmin($this->admin)->withMember($this->agent)->create();
    enterCompany($this->company);

    $this->customer = Customer::create(['email' => 'rahul@example.com', 'name' => 'Rahul Verma']);
    $this->ask = fn (string $question = 'Do you sell gift cards?'): Ticket => app(OpenTicket::class)->handle($this->customer, 'Question', $question);
    $this->answer = fn (Ticket $ticket, string $reply = 'Yes, a gift card costs 500 rupees or more.') => app(ReplyAsAgent::class)
        ->handle(Membership::firstWhere('user_id', $this->agent->id), $ticket->id, $reply, (int) $ticket->messages()->max('id'));
    $this->me = fn (User $user) => Membership::firstWhere('user_id', $user->id);
});

test('an answer the AI did not have becomes an article that helps the next customer', function () {
    ($this->answer)(($this->ask)());

    expect(ArticleSuggestion::sole())->status->toBe(SuggestionStatus::Ready)->title->toBe('Gift cards')
        ->and(Article::count())->toBe(0);

    Livewire::actingAs($this->admin)->test('pages::assist.article-suggestions')
        ->assertSee('Do you sell gift cards?')
        ->assertSet('title', 'Gift cards')
        ->set('title', 'Buying gift cards')
        ->call('publish')->assertHasNoErrors()->assertDontSee('Teach the AI');

    expect(Article::sole())->title->toBe('Buying gift cards')->is_published->toBeTrue()
        ->and(ArticleSuggestion::sole())->status->toBe(SuggestionStatus::Published)->article_id->toBe(Article::sole()->id);

    ($this->ask)('How much is a gift card?');
    expect(AiDraft::latest('id')->first())->status->toBe(DraftStatus::Ready)->body->toBe('Gift cards start at 500 rupees.');
});

test('nothing is suggested when the AI already had an answer', function () {
    app(SaveArticle::class)->handle(null, 'Gift cards', 'A gift card costs 500 rupees.', publish: true);
    ($this->answer)(($this->ask)());

    expect(ArticleSuggestion::count())->toBe(0);
    ArticleDrafter::assertNeverPrompted();
});

test('replies that do not make a safe article are not suggested', function (array $article, string $reply) {
    ArticleDrafter::fake([[...['title' => 'Gift cards', 'is_general' => true], ...$article]]);
    ($this->answer)(($this->ask)(), $reply);

    expect(ArticleSuggestion::sole())->status->toBe(SuggestionStatus::NotUseful)->body->toBeNull();
})->with([
    'only about this customer' => [['body' => 'Your gift card was sent.', 'is_general' => false], 'I sent your gift card.'],
    'not what the agent said' => [['body' => 'Everything is free for everyone.'], 'We cannot do that for a gift card.'],
    'a different number' => [['body' => 'A gift card costs 50 rupees.'], 'A gift card costs 500 rupees.'],
    'names the customer' => [['body' => 'Rahul can buy a gift card.'], 'Yes Rahul, you can buy a gift card.'],
    'contains an email address' => [['body' => 'For a gift card write to priya@example.com.'], 'For a gift card write to priya@example.com.'],
    'no title' => [['title' => ' ', 'body' => 'We sell gift cards.'], 'We sell gift cards.'],
]);

test('only the invented sentence is removed', function () {
    ArticleDrafter::fake([['title' => 'Gift cards', 'body' => 'A gift card costs 1,000 rupees. We also offer free phones. Gift cards last 12 months.', 'is_general' => true]]);
    ($this->answer)(($this->ask)(), 'A gift card costs 1000 rupees and lasts 12 months.');

    expect(ArticleSuggestion::sole()->body)->toBe('A gift card costs 1,000 rupees. Gift cards last 12 months.');
});

test('the same answer is suggested only once', function () {
    ($this->answer)(($this->ask)());
    ($this->answer)(($this->ask)('Can I buy a gift card?'));

    expect(ArticleSuggestion::oldest('id')->pluck('status')->all())->toBe([SuggestionStatus::Ready, SuggestionStatus::NotUseful]);
});

test('one reply never gets two suggestions', function () {
    $ticket = ($this->ask)();
    Queue::fake();
    $reply = ($this->answer)($ticket);
    app(SuggestArticle::class)->handle($ticket->id, $reply->id);

    expect(ArticleSuggestion::count())->toBe(1);
    Queue::assertPushedOn('ai', DraftArticle::class);
});

test('a suggestion can only be decided once', function () {
    ($this->answer)(($this->ask)());
    $review = app(ReviewSuggestion::class);
    $id = ArticleSuggestion::sole()->id;
    $review->publish(($this->me)($this->admin), $id, 'Gift cards', 'Text');

    expect(fn () => $review->publish(($this->me)($this->admin), $id, 'Gift cards', 'Text'))->toThrow(SuggestionUnavailable::class)
        ->and(fn () => $review->dismiss(($this->me)($this->admin), $id))->toThrow(SuggestionUnavailable::class)
        ->and(Article::count())->toBe(1);
});

test('a dismissed suggestion creates no article', function () {
    ($this->answer)(($this->ask)());

    Livewire::actingAs($this->admin)->test('pages::assist.article-suggestions')->call('dismiss')->assertDontSee('Teach the AI');

    expect(ArticleSuggestion::sole()->status)->toBe(SuggestionStatus::Dismissed)->and(Article::count())->toBe(0);
});

test('agents do not see suggestions and cannot decide on them', function () {
    ($this->answer)(($this->ask)());

    $this->actingAs($this->agent)->get(route('articles.index'))->assertOk()->assertDontSee('Teach the AI');
    Livewire::actingAs($this->agent)->test('pages::assist.article-suggestions')->assertForbidden();
    $this->actingAs($this->admin)->get(route('articles.index'))->assertSee('Teach the AI');

    // An admin who loses the role while the page is open.
    $page = Livewire::actingAs($this->admin)->test('pages::assist.article-suggestions');
    ($this->me)($this->admin)->update(['role' => Role::Agent]);
    $page->call('publish')->assertForbidden();
    expect(Article::count())->toBe(0);
});

test('suggestions stay inside their company', function () {
    ($this->answer)(($this->ask)());
    $stranger = User::factory()->create();
    enterCompany(Organization::factory()->withAdmin($stranger)->create());

    Livewire::actingAs($stranger)->test('pages::assist.article-suggestions')->assertDontSee('gift cards');
});

test('an agent\'s reply is sent even if the AI fails', function () {
    ArticleDrafter::fake(fn () => throw new RuntimeException('offline'));
    Queue::fake();
    $ticket = ($this->ask)();
    AiDraft::query()->update(['status' => DraftStatus::NoAnswer]);
    ($this->answer)($ticket);

    new DraftArticle(ArticleSuggestion::sole()->id)->failed(new RuntimeException('offline'));

    expect($ticket->messages()->count())->toBe(2)->and(ArticleSuggestion::sole()->status)->toBe(SuggestionStatus::Failed);
});
