<?php

use App\Models\User;
use App\Modules\Assist\Actions\RequestDraft;
use App\Modules\Assist\Actions\ReviewDraft;
use App\Modules\Assist\Agents\ReplyDrafter;
use App\Modules\Assist\Enums\DraftStatus;
use App\Modules\Assist\Exceptions\DraftUnavailable;
use App\Modules\Assist\Jobs\GenerateDraft;
use App\Modules\Assist\Models\AiDraft;
use App\Modules\Assist\Models\AiDraftSource;
use App\Modules\Knowledge\Actions\SaveArticle;
use App\Modules\Knowledge\Models\Article;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tickets\Actions\OpenTicket;
use App\Modules\Tickets\Actions\ReplyAsAgent;
use App\Modules\Tickets\Actions\ReplyAsCustomer;
use App\Modules\Tickets\Events\CustomerMessageReceived;
use App\Modules\Tickets\Exceptions\TicketRuleViolation;
use App\Modules\Tickets\Models\Customer;
use App\Modules\Tickets\Models\Ticket;
use App\Modules\Tickets\Support\CurrentCustomer;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Ai\Prompts\AgentPrompt;
use Livewire\Livewire;

beforeEach(function () {
    Mail::fake();
    fakeMeanings();
    ReplyDrafter::fake(fn () => ['can_answer' => true, 'reply' => 'Yes, a refund is possible within 15 days.']);

    $this->user = User::factory()->create(['name' => 'Arjun']);
    $this->company = Organization::factory()->withMember($this->user)->create(['name' => 'ShoeKart']);
    enterCompany($this->company);
    $this->member = Membership::sole();

    app(SaveArticle::class)->handle(null, 'Refund policy', 'You can get a refund within 15 days.', publish: true);

    $this->customer = Customer::create(['email' => 'rahul@example.com', 'name' => 'Rahul']);
    $this->ask = fn (string $question = 'Can I get a refund?'): Ticket => app(OpenTicket::class)->handle($this->customer, 'Shoes', $question);
    $this->panel = fn (Ticket $ticket) => Livewire::actingAs($this->user)->test('pages::assist.draft-panel', ['ticketId' => $ticket->id]);
});

test('a question gets a draft with its source, and nothing is sent', function () {
    $ticket = ($this->ask)();
    $draft = AiDraft::sole();

    expect($draft->status)->toBe(DraftStatus::Ready)
        ->and($draft->body)->toBe('Yes, a refund is possible within 15 days.')
        ->and($draft->sources()->pluck('title')->all())->toBe(['Refund policy'])
        ->and($ticket->messages()->count())->toBe(1);

    ReplyDrafter::assertPrompted(fn (AgentPrompt $prompt) => $prompt->contains('refund within 15 days') && $prompt->contains('Can I get a refund?'));
});

test('without a matching article the AI is not asked at all', function () {
    ($this->ask)('Do you sell gift cards?');

    expect(AiDraft::sole()->status)->toBe(DraftStatus::NoAnswer);
    ReplyDrafter::assertNeverPrompted();
});

test('unreliable answers are not shown', function (array $answer) {
    ReplyDrafter::fake([$answer]);
    ($this->ask)();

    expect(AiDraft::sole())->status->toBe(DraftStatus::NoAnswer)->body->toBeNull()
        ->and(AiDraftSource::count())->toBe(0);
})->with([
    'the AI says it cannot answer' => [['can_answer' => false, 'reply' => 'Maybe a refund?']],
    'the answer itself is not supported' => [['can_answer' => true, 'reply' => 'You get a free phone! A refund is possible too.']],
    'the reply is empty' => [['can_answer' => true, 'reply' => '  ']],
]);

test('sentences that no article supports are removed', function () {
    ReplyDrafter::fake([['can_answer' => true, 'reply' => 'A refund is possible within 15 days. You also get a free phone! Refund requests are free.']]);
    ($this->ask)();

    expect(AiDraft::sole())->status->toBe(DraftStatus::Ready)
        ->body->toBe('A refund is possible within 15 days. Refund requests are free.')
        ->and(AiDraftSource::count())->toBe(1);
});

test('an agent can edit and send a draft', function () {
    $ticket = ($this->ask)();

    ($this->panel)($ticket)->assertSet('body', 'Yes, a refund is possible within 15 days.')->assertSee('Refund policy')
        ->set('body', 'Yes! Within 15 days of delivery.')->call('send')->assertHasNoErrors()->assertDispatched('draft-sent')->assertDontSee('Suggested reply');

    expect($ticket->messages()->latest('id')->first())->body->toBe('Yes! Within 15 days of delivery.')->author_name->toBe('Arjun')
        ->and(AiDraft::sole())->status->toBe(DraftStatus::Approved)->was_edited->toBeTrue()->reviewed_by_id->toBe($this->member->id);
});

test('a draft can only be sent once', function () {
    $ticket = ($this->ask)();
    $review = app(ReviewDraft::class);
    $review->approve($this->member, AiDraft::sole()->id, 'Yes.');

    expect(fn () => $review->approve($this->member, AiDraft::sole()->id, 'Yes.'))->toThrow(DraftUnavailable::class)
        ->and($ticket->messages()->count())->toBe(2);
});

test('a draft is held back when the customer has written again', function () {
    $ticket = ($this->ask)();
    $draft = AiDraft::sole();

    // The customer's message is saved, but its event has not been handled yet.
    Queue::fake();
    Event::fake([CustomerMessageReceived::class]);
    app(ReplyAsCustomer::class)->handle($this->customer, $ticket->id, 'Actually, I want a refund for two pairs.');

    expect(fn () => app(ReviewDraft::class)->approve($this->member, $draft->id, 'Yes.'))->toThrow(TicketRuleViolation::class)
        ->and($draft->refresh()->status)->toBe(DraftStatus::Ready);
});

test('a new customer message replaces the draft', function () {
    $ticket = ($this->ask)();
    app(ReplyAsCustomer::class)->handle($this->customer, $ticket->id, 'And what about a refund for socks?');

    expect(AiDraft::oldest('id')->pluck('status')->all())->toBe([DraftStatus::Superseded, DraftStatus::Ready]);
});

test('a reply written by hand retires the draft', function () {
    $ticket = ($this->ask)();
    app(ReplyAsAgent::class)->handle($this->member, $ticket->id, 'Hello', (int) $ticket->messages()->max('id'));

    expect(AiDraft::sole()->status)->toBe(DraftStatus::Superseded);
});

test('a slow answer to an old message is thrown away', function () {
    ReplyDrafter::fake(function () {
        AiDraft::query()->update(['status' => DraftStatus::Superseded]);

        return ['can_answer' => true, 'reply' => 'Too late'];
    });
    ($this->ask)();

    expect(AiDraft::sole())->status->toBe(DraftStatus::Superseded)->body->toBeNull();
});

test('the same message never gets two drafts', function () {
    $ticket = ($this->ask)();
    app(RequestDraft::class)->handle($ticket->id, (int) $ticket->messages()->max('id'));

    expect(AiDraft::count())->toBe(1);
    ReplyDrafter::assertPromptedTimes(1);
});

test('tickets keep working when the AI is down, and the draft can be retried', function () {
    Queue::fake();
    $ticket = ($this->ask)();
    $draft = AiDraft::sole();
    Queue::assertPushedOn('ai', GenerateDraft::class);

    new GenerateDraft($draft->id)->failed(new RuntimeException('offline'));
    ($this->panel)($ticket)->assertSee('The AI could not be reached')->call('retry')->assertSee('Looking through your help articles');

    expect($draft->refresh()->status)->toBe(DraftStatus::Queued);
    Queue::assertPushedTimes(GenerateDraft::class, 2);
});

test('a draft waits for articles that are still being indexed', function () {
    Article::query()->update(['indexed_at' => null]);
    Queue::fake();
    ($this->ask)();

    $job = new GenerateDraft(AiDraft::sole()->id)->withFakeQueueInteractions();
    app()->call([$job, 'handle']);

    $job->assertReleased(15);
    expect(AiDraft::sole()->status)->toBe(DraftStatus::Queued);
});

test('drafts belong to one company', function () {
    $ticket = ($this->ask)();
    $stranger = User::factory()->create();
    $other = Organization::factory()->withAdmin($stranger)->create();
    enterCompany($other);

    Livewire::actingAs($stranger)->test('pages::assist.draft-panel', ['ticketId' => $ticket->id])->assertDontSee('Yes, a refund is possible within 15 days.');
});

test('customers never see a draft', function () {
    $ticket = ($this->ask)();
    app(CurrentCustomer::class)->signIn($this->customer);

    $this->get(route('portal.tickets.show', $ticket->number))->assertOk()->assertSee('Can I get a refund?')->assertDontSee('Yes, a refund is possible within 15 days.');
});
