<?php

use App\Models\User;
use App\Modules\Integrations\Enums\DeliveryStatus;
use App\Modules\Integrations\Exceptions\UnsafeWebhookUrl;
use App\Modules\Integrations\Jobs\DeliverWebhook;
use App\Modules\Integrations\Models\WebhookDelivery;
use App\Modules\Integrations\Models\WebhookEndpoint;
use App\Modules\Integrations\Support\PublicAddress;
use App\Modules\Integrations\Support\WebhookSignature;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tickets\Actions\OpenTicket;
use App\Modules\Tickets\Actions\ReplyAsAgent;
use App\Modules\Tickets\Models\Customer;
use App\Modules\Tickets\Models\Ticket;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    Mail::fake();
    $this->addresses = ['hooks.example.com' => ['93.184.215.14'], 'sneaky.example.com' => ['93.184.215.14', '10.0.0.5'], 'inside.example.com' => ['172.20.0.4']];
    $this->app->bind(PublicAddress::class, fn () => new PublicAddress(fn (string $host) => $this->addresses[$host] ?? []));

    $this->admin = User::factory()->create(['name' => 'Priya']);
    $this->company = Organization::factory()->withAdmin($this->admin)->create();
    enterCompany($this->company);

    $this->endpoint = fn (array $events = ['ticket.created', 'ticket.status_changed', 'message.created'], string $url = 'https://hooks.example.com/in') => WebhookEndpoint::create([
        'url' => $url, 'secret' => WebhookSignature::newSecret(), 'events' => $events,
    ]);
    $this->open = fn (): Ticket => app(OpenTicket::class)->handle(Customer::firstOrCreate(['email' => 'rahul@example.com'], ['name' => 'Rahul']), 'Help', 'Please help me.');
    $this->page = fn (?User $user = null) => Livewire::actingAs($user ?? $this->admin)->test('pages::integrations.webhooks');
});

test('each event is sent once with the right content', function () {
    Http::fake(['hooks.example.com/*' => Http::response(status: 204)]);
    ($this->endpoint)();

    $ticket = ($this->open)();
    app(ReplyAsAgent::class)->handle(Membership::sole(), $ticket->id, 'Sure!', (int) $ticket->messages()->max('id'));

    expect(WebhookDelivery::oldest('id')->pluck('event')->all())->toBe(['ticket.created', 'message.created', 'ticket.status_changed', 'message.created'])
        ->and(WebhookDelivery::where('status', DeliveryStatus::Delivered)->count())->toBe(4);

    $last = json_decode(WebhookDelivery::latest('id')->first()->payload, true);
    expect($last['data']['message'])->author_type->toBe('agent')->body->toBe('Sure!')
        ->and($last['data']['ticket'])->number->toBe(1)->customer->toBe(['name' => 'Rahul', 'email' => 'rahul@example.com']);
});

test('the signature matches the standard webhooks example', function () {
    // Published test values: https://github.com/standard-webhooks/standard-webhooks
    expect(WebhookSignature::sign('whsec_MfKQ9r8GKYqrTwjUPD8ILPZIo2LaLaSw', 'msg_p5jXN8AQM9LWM0D4loKWxJek', 1614265330, '{"test": 2432232314}'))
        ->toBe('v1,g0hM9SsE+OTPJTGt/tmIKtSyZlE3uFJELVlNIOLJ1OE=');
});

test('a receiver can check the signature of what we send', function () {
    Http::fake(['hooks.example.com/*' => Http::response()]);
    $endpoint = ($this->endpoint)(['ticket.created']);
    ($this->open)();

    Http::assertSent(function (Request $request) use ($endpoint) {
        $expected = WebhookSignature::sign($endpoint->secret, $request->header('webhook-id')[0], (int) $request->header('webhook-timestamp')[0], $request->body());

        return $request->header('webhook-signature')[0] === $expected && json_decode($request->body())->id === $request->header('webhook-id')[0];
    });
    expect(DB::table('webhook_endpoints')->value('secret'))->not->toContain('whsec_');
});

test('addresses inside our own network are refused', function (string $url) {
    expect(fn () => app(PublicAddress::class)->resolve($url))->toThrow(UnsafeWebhookUrl::class);
})->with([
    'http://hooks.example.com/in', 'https://hooks.example.com:8443/in', 'https://user:pass@hooks.example.com/in', 'ftp://hooks.example.com',
    'https://localhost/', 'https://db/', 'https://unknown.example.com/', 'https://inside.example.com/', 'https://sneaky.example.com/',
    'https://127.0.0.1/', 'https://10.0.0.1/', 'https://169.254.169.254/latest/meta-data', 'https://100.64.0.1/', 'https://0.0.0.0/', 'https://224.0.0.1/',
    'https://[::1]/', 'https://[::ffff:127.0.0.1]/', 'https://[fc00::1]/', 'https://[64:ff9b::7f00:1]/', 'https://[ff02::1]/', 'https://2130706433/', 'https://0x7f.1/',
]);

test('public addresses are allowed', function (string $url, string $ip) {
    expect(app(PublicAddress::class)->resolve($url)['ip'])->toBe($ip);
})->with([
    ['https://hooks.example.com/in?key=1', '93.184.215.14'],
    ['https://8.8.8.8/', '8.8.8.8'],
    ['https://[2606:4700:4700::1111]/', '2606:4700:4700::1111'],
]);

test('the real web client accepts our settings and uses the checked address', function (string $ip) {
    // Not a stand-in. This name does not exist, so "could not connect" (error 7)
    // instead of "could not find" (error 6) proves that no new lookup was made.
    expect(fn () => new Client()->post('https://hooks.example.com/in', ['timeout' => 3, ...DeliverWebhook::connection('hooks.example.com', $ip)]))
        ->toThrow(ConnectException::class, 'cURL error 7');
})->with(['127.0.0.1', '::1']);

test('an address that becomes private later is not called', function () {
    Http::fake();
    ($this->endpoint)(['ticket.created']);
    $this->addresses['hooks.example.com'] = ['10.0.0.5'];

    ($this->open)();

    Http::assertNothingSent();
    expect(WebhookDelivery::sole())->status->not->toBe(DeliveryStatus::Delivered)->error->toContain('public internet');
});

test('a redirect counts as a failure and is not followed', function () {
    Http::fake(['hooks.example.com/*' => Http::response(status: 302, headers: ['Location' => 'https://10.0.0.1/'])]);
    ($this->endpoint)(['ticket.created']);
    ($this->open)();

    Http::assertSentCount(1);
    expect(WebhookDelivery::sole())->status->toBe(DeliveryStatus::Pending)->response_status->toBe(302);
});

test('a failed delivery is tried again later, then given up', function () {
    Http::fake(['hooks.example.com/*' => Http::response(status: 500)]);
    $endpoint = ($this->endpoint)(['ticket.created']);
    Queue::fake();
    ($this->open)();
    Queue::assertPushedOn('webhooks', DeliverWebhook::class);
    $id = WebhookDelivery::sole()->id;

    foreach ([...DeliverWebhook::RETRY_AFTER, null] as $index => $wait) {
        $job = new DeliverWebhook($id)->withFakeQueueInteractions();
        $job->job->attempts = $index + 1;
        app()->call([$job, 'handle']);
        $wait === null ? $job->assertNotReleased() : $job->assertReleased($wait);
    }

    expect(WebhookDelivery::sole())->status->toBe(DeliveryStatus::Failed)->attempts->toBe(6)
        ->and($endpoint->refresh()->failures_in_a_row)->toBe(1);
});

test('a webhook that keeps failing is turned off, and an admin can turn it on', function () {
    Http::fake();
    $endpoint = ($this->endpoint)(['ticket.created']);
    $endpoint->update(['failures_in_a_row' => WebhookEndpoint::MAX_FAILURES - 1]);
    Queue::fake();
    ($this->open)();
    new DeliverWebhook(WebhookDelivery::sole()->id)->failed(new RuntimeException);

    expect($endpoint->refresh()->disabled_at)->not->toBeNull();
    ($this->open)();
    expect(WebhookDelivery::count())->toBe(1);

    ($this->page)()->assertSee('Turned off after 10')->call('turnOn', $endpoint->id);
    expect($endpoint->refresh())->disabled_at->toBeNull()->failures_in_a_row->toBe(0);
});

test('an admin can add, test and delete a webhook', function () {
    Http::fake(['hooks.example.com/*' => Http::response()]);

    $page = ($this->page)()->set('url', 'https://hooks.example.com/in')->set('events', ['ticket.created'])->call('add')
        ->assertHasNoErrors()->assertSee('whsec_');
    $endpoint = WebhookEndpoint::sole();

    // The secret is only in that one answer.
    $page->call('test', $endpoint->id)->assertDontSee('whsec_')->assertSee('Delivered');
    expect($endpoint->events)->toBe(['ticket.created'])->and(WebhookDelivery::sole()->event)->toBe('test');

    $page->call('delete', $endpoint->id);
    expect(WebhookEndpoint::count())->toBe(0)->and(WebhookDelivery::count())->toBe(0);
});

test('the form refuses unsafe addresses and unknown events', function () {
    ($this->page)()->set('url', 'https://inside.example.com/')->call('add')->assertHasErrors('url');
    ($this->page)()->set('url', 'https://hooks.example.com/')->set('events', ['user.deleted'])->call('add')->assertHasErrors('events.0');
    ($this->page)()->set('url', 'https://hooks.example.com/')->set('events', [])->call('add')->assertHasErrors('events');

    expect(WebhookEndpoint::count())->toBe(0);
});

test('a failed delivery can be sent again, but a delivered one cannot', function () {
    Http::fake(['hooks.example.com/*' => Http::response()]);
    ($this->endpoint)(['ticket.created']);
    ($this->open)();
    $id = WebhookDelivery::sole()->id;

    ($this->page)()->call('resend', $id);
    Http::assertSentCount(1);

    WebhookDelivery::query()->update(['status' => DeliveryStatus::Failed]);
    ($this->page)()->call('resend', $id);
    Http::assertSentCount(2);
});

test('only admins of the company can manage integrations', function () {
    $agent = User::factory()->create();
    inCompany($this->company, fn () => Membership::create(['user_id' => $agent->id, 'role' => 'agent']));
    $endpoint = ($this->endpoint)();

    $this->actingAs($agent)->get(route('integrations.index'))->assertForbidden();
    ($this->page)($agent)->call('delete', $endpoint->id)->assertForbidden();
    Livewire::actingAs($agent)->test('pages::integrations.tokens')->set('name', 'Mine')->call('create')->assertForbidden();

    $stranger = User::factory()->create();
    enterCompany(Organization::factory()->withAdmin($stranger)->create());
    ($this->page)($stranger)->assertDontSee('hooks.example.com')->call('delete', $endpoint->id)->assertNotFound();
});

test('a token is shown once and can be deleted', function () {
    $page = Livewire::actingAs($this->admin)->test('pages::integrations.tokens')
        ->set('name', 'Website')->set('access', 'write')->set('days', 30)->call('create')->assertHasNoErrors()->assertSee('nextup_');
    $token = $this->company->tokens()->sole();

    expect($token->abilities)->toBe(['tickets:read', 'tickets:write'])->and($token->expires_at->isSameDay(now()->addDays(30)))->toBeTrue();
    $page->call('$refresh')->assertDontSee('nextup_');

    // Another company's token cannot be deleted from here.
    $other = Organization::factory()->create()->createToken('Theirs')->accessToken;
    $page->call('revoke', $other->id)->call('revoke', $token->id);
    expect(DB::table('personal_access_tokens')->pluck('id')->all())->toBe([$other->id]);
});

test('replying works even if webhooks are broken', function () {
    ($this->endpoint)();
    DB::table('webhook_endpoints')->update(['secret' => 'not encrypted']);

    expect(($this->open)()->number)->toBe(1);
});
