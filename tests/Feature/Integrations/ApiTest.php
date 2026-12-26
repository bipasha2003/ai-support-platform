<?php

use App\Models\User;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use App\Modules\Tickets\Actions\OpenTicket;
use App\Modules\Tickets\Actions\ReplyAsCustomer;
use App\Modules\Tickets\Enums\TicketStatus;
use App\Modules\Tickets\Models\Customer;
use App\Modules\Tickets\Models\Ticket;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();

    $this->company = Organization::factory()->create();
    $this->other = Organization::factory()->create();
    $this->token = $this->company->createToken('Website', ['tickets:read', 'tickets:write'])->plainTextToken;
    $this->open = fn (Organization $company, string $email = 'rahul@example.com', string $subject = 'Help'): Ticket => inCompany(
        $company,
        fn () => app(OpenTicket::class)->handle(Customer::firstOrCreate(['email' => $email], ['name' => 'Rahul']), $subject, 'Please help me.'),
    );
    $this->call_ = function (string $method, string $path, array $body = [], array $headers = [], ?string $token = null) {
        // Each real request starts without a company or a signed-in caller.
        app(CurrentOrganization::class)->clear();
        Auth::forgetGuards();

        return $this->withHeaders(['Authorization' => 'Bearer '.($token ?? $this->token), ...$headers])->json($method, "/api/v1/{$path}", $body);
    };
    $this->newTicket = ['data' => ['type' => 'tickets', 'attributes' => [
        'subject' => 'Shoes do not fit', 'body' => 'Can I return them?', 'customer_email' => 'Sara@Example.com', 'customer_name' => 'Sara',
    ]]];
});

test('requests without a valid token are refused', function (Closure $token) {
    ($this->call_)('GET', 'tickets', token: $token->call($this))
        ->assertStatus(401)
        ->assertHeader('Content-Type', 'application/vnd.api+json')
        ->assertJsonPath('errors.0.status', '401');
})->with([
    'none' => [fn () => ''],
    'invented' => [fn () => 'nextup_abc'],
    'expired' => [fn () => $this->company->createToken('Old', ['tickets:read'], now()->subMinute())->plainTextToken],
    'deleted' => [function () {
        $new = $this->company->createToken('Gone', ['tickets:read']);
        $new->accessToken->delete();

        return $new->plainTextToken;
    }],
    'of a deleted company' => [function () {
        $gone = Organization::factory()->create();
        $token = $gone->createToken('Gone', ['tickets:read'])->plainTextToken;
        $gone->delete();

        return $token;
    }],
]);

test('a browser login does not work for the api', function () {
    $user = User::factory()->create();
    Organization::factory()->withAdmin($user)->create();

    $this->actingAs($user)->getJson('/api/v1/tickets')->assertUnauthorized();
});

test('a read token cannot change anything', function () {
    $ticket = ($this->open)($this->company);
    $read = $this->company->createToken('Report', ['tickets:read'])->plainTextToken;

    ($this->call_)('GET', 'tickets', token: $read)->assertOk();
    ($this->call_)('POST', 'tickets', $this->newTicket, token: $read)->assertForbidden();
    ($this->call_)('PATCH', "tickets/{$ticket->number}", [], token: $read)->assertForbidden();
    ($this->call_)('POST', "tickets/{$ticket->number}/messages", [], token: $read)->assertForbidden();
});

test('a token only reaches its own company', function () {
    $mine = ($this->open)($this->company, subject: 'Mine');
    ($this->open)($this->other, subject: 'Theirs');
    $theirs = ($this->open)($this->other, subject: 'Theirs too');

    ($this->call_)('GET', 'tickets')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.attributes.subject', 'Mine');
    ($this->call_)('GET', "tickets/{$mine->number}")->assertOk();
    ($this->call_)('GET', "tickets/{$theirs->number}")->assertNotFound()->assertJsonPath('errors.0.detail', 'This does not exist.');
    ($this->call_)('POST', "tickets/{$theirs->number}/messages", ['data' => ['type' => 'messages', 'attributes' => ['body' => 'Hi']]])->assertNotFound();
});

test('a ticket has the json:api format and can include its messages', function () {
    $ticket = ($this->open)($this->company);
    inCompany($this->company, fn () => app(ReplyAsCustomer::class)->handle($ticket->customer, $ticket->id, 'More details'));

    ($this->call_)('GET', "tickets/{$ticket->number}")
        ->assertHeader('Content-Type', 'application/vnd.api+json')
        ->assertJsonPath('data.type', 'tickets')
        ->assertJsonPath('data.id', (string) $ticket->number)
        ->assertJsonPath('data.attributes.customer_email', 'rahul@example.com')
        ->assertJsonMissingPath('included');

    ($this->call_)('GET', "tickets/{$ticket->number}?include=messages&fields[messages]=body")
        ->assertJsonCount(2, 'included')
        ->assertJsonPath('included.0.type', 'messages')
        ->assertJsonPath('included.0.attributes', ['body' => 'Please help me.'])
        ->assertJsonPath('included.1.attributes', ['body' => 'More details']);
});

test('lists can be filtered and followed page by page', function () {
    foreach (range(1, 5) as $number) {
        ($this->open)($this->company, subject: "Ticket {$number}");
    }
    ($this->open)($this->company, 'sara@example.com', 'From Sara');
    inCompany($this->company, fn () => Ticket::firstWhere('subject', 'Ticket 1')->moveTo(TicketStatus::Closed, 'Priya'));

    ($this->call_)('GET', 'tickets?filter[customer_email]=SARA@example.com')->assertJsonCount(1, 'data')->assertJsonPath('data.0.attributes.subject', 'From Sara');
    ($this->call_)('GET', 'tickets?filter[status]=closed')->assertJsonCount(1, 'data');

    $seen = [];
    $path = 'tickets?page[size]=2&filter[status]=open';
    while ($path !== null) {
        $page = ($this->call_)('GET', $path)->assertOk();
        $seen = [...$seen, ...$page->json('data.*.attributes.subject')];
        $path = $page->json('links.next') === null ? null : str($page->json('links.next'))->after('/api/v1/')->toString();
    }

    expect($seen)->toBe(['From Sara', 'Ticket 5', 'Ticket 4', 'Ticket 3', 'Ticket 2']);
});

test('listing tickets takes the same number of queries for one or many', function () {
    $count = function (): int {
        DB::enableQueryLog();
        DB::flushQueryLog();
        ($this->call_)('GET', 'tickets?include=messages')->assertOk();

        return count(DB::getQueryLog());
    };
    ($this->open)($this->company);
    $count(); // The first request also prepares the rate limit.
    $one = $count();
    foreach (range(1, 4) as $ignored) {
        ($this->open)($this->company);
    }

    expect($count())->toBe($one);
});

test('wrong input explains which field is wrong', function (string $method, string $path, array $body, string $source, string $where) {
    ($this->open)($this->company);

    ($this->call_)($method, $path, $body)->assertStatus(422)->assertJsonPath("errors.0.source.{$source}", $where);
})->with([
    'unknown status' => ['GET', 'tickets?filter[status]=lost', [], 'parameter', 'filter[status]'],
    'unknown filter' => ['GET', 'tickets?filter[secret]=1', [], 'parameter', 'filter'],
    'page too large' => ['GET', 'tickets?page[size]=5000', [], 'parameter', 'page[size]'],
    'broken cursor' => ['GET', 'tickets?page[cursor]='.base64_encode('{"wrong":1,"_pointsToNextItems":true}'), [], 'parameter', 'page[cursor]'],
    'missing subject' => ['POST', 'tickets', ['data' => ['type' => 'tickets', 'attributes' => ['body' => 'Hi', 'customer_email' => 'a@example.com']]], 'pointer', '/data/attributes/subject'],
    'read-only field' => ['PATCH', 'tickets/1', ['data' => ['type' => 'tickets', 'id' => '1', 'attributes' => ['subject' => 'New']]], 'pointer', '/data/attributes'],
    'different id' => ['PATCH', 'tickets/1', ['data' => ['type' => 'tickets', 'id' => '2', 'attributes' => ['status' => 'closed']]], 'pointer', '/data/id'],
]);

test('a ticket can be opened, answered and updated', function () {
    ($this->call_)('POST', 'tickets', $this->newTicket)
        ->assertCreated()
        ->assertHeader('Location', url('/api/v1/tickets/1'))
        ->assertJsonPath('data.attributes.customer_email', 'sara@example.com');

    ($this->call_)('POST', 'tickets/1/messages', ['data' => ['type' => 'messages', 'attributes' => ['body' => 'Size 9']]])
        ->assertCreated()->assertJsonPath('data.attributes.author_type', 'customer');

    ($this->call_)('PATCH', 'tickets/1', ['data' => ['type' => 'tickets', 'id' => '1', 'attributes' => ['priority' => 'high', 'status' => 'closed']]])
        ->assertOk()->assertJsonPath('data.attributes.status', 'closed')->assertJsonPath('data.attributes.priority', 'high');

    inCompany($this->company, fn () => expect(Ticket::sole()->events()->latest('id')->first()->description())->toBe('API (Website) changed the status to Closed'));
});

test('a change that is not allowed changes nothing', function () {
    $ticket = ($this->open)($this->company);
    inCompany($this->company, fn () => $ticket->moveTo(TicketStatus::Closed, 'Priya'));

    ($this->call_)('PATCH', 'tickets/1', ['data' => ['type' => 'tickets', 'id' => '1', 'attributes' => ['priority' => 'high', 'status' => 'open']]])
        ->assertStatus(409)->assertJsonPath('errors.0.status', '409');

    expect(DB::table('tickets')->value('priority'))->toBe('normal');
});

test('repeating a request with the same key does the work once', function () {
    $first = ($this->call_)('POST', 'tickets', $this->newTicket, ['Idempotency-Key' => 'abc'])->assertCreated();
    $second = ($this->call_)('POST', 'tickets', $this->newTicket, ['Idempotency-Key' => 'abc'])->assertCreated()->assertHeader('Idempotency-Replayed', 'true');

    expect($second->json())->toBe($first->json())->and(DB::table('tickets')->count())->toBe(1);

    $different = $this->newTicket;
    $different['data']['attributes']['subject'] = 'Something else';
    ($this->call_)('POST', 'tickets', $different, ['Idempotency-Key' => 'abc'])->assertStatus(422);
});

test('a key is private to its company', function () {
    ($this->call_)('POST', 'tickets', $this->newTicket, ['Idempotency-Key' => 'abc'])->assertCreated();
    $theirs = $this->other->createToken('Theirs', ['tickets:write'])->plainTextToken;

    ($this->call_)('POST', 'tickets', $this->newTicket, ['Idempotency-Key' => 'abc'], $theirs)->assertCreated()->assertHeaderMissing('Idempotency-Replayed');
});

test('a failed request does not use up its key', function () {
    ($this->call_)('POST', 'tickets', ['data' => ['type' => 'tickets']], ['Idempotency-Key' => 'abc'])->assertStatus(422);
    expect(DB::table('idempotency_keys')->count())->toBe(0);

    ($this->call_)('POST', 'tickets', $this->newTicket, ['Idempotency-Key' => 'abc'])->assertCreated();
});

test('each token has its own rate limit', function () {
    foreach (range(1, 120) as $ignored) {
        ($this->call_)('GET', 'tickets');
    }

    ($this->call_)('GET', 'tickets')->assertStatus(429)->assertHeader('Retry-After')->assertJsonPath('errors.0.status', '429');
    ($this->call_)('GET', 'tickets', token: $this->other->createToken('B', ['tickets:read'])->plainTextToken)->assertOk();
});

test('old keys are deleted after a day', function () {
    ($this->call_)('POST', 'tickets', $this->newTicket, ['Idempotency-Key' => 'abc']);
    app(CurrentOrganization::class)->clear();

    $this->artisan('integrations:prune');
    expect(DB::table('idempotency_keys')->count())->toBe(1);

    $this->travel(25)->hours();
    $this->artisan('integrations:prune');
    expect(DB::table('idempotency_keys')->count())->toBe(0);
});
