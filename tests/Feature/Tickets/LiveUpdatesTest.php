<?php

use App\Models\User;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tickets\Actions\OpenTicket;
use App\Modules\Tickets\Actions\ReplyAsCustomer;
use App\Modules\Tickets\Events\TicketChanged;
use App\Modules\Tickets\Models\Customer;
use App\Modules\Tickets\Models\Ticket;
use App\Modules\Tickets\Support\CurrentCustomer;
use Illuminate\Broadcasting\BroadcastEvent;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    Mail::fake();

    // Tests normally broadcast nowhere. Use the real driver so channel rules are checked.
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.key' => 'key',
        'broadcasting.connections.reverb.secret' => 'secret',
        'broadcasting.connections.reverb.app_id' => 'app',
    ]);
    require app_path('Modules/Tickets/channels.php');
    Event::fake([TicketChanged::class]);

    $this->agent = User::factory()->create();
    $this->company = Organization::factory()->withMember($this->agent)->create();
    enterCompany($this->company);

    $this->customer = Customer::create(['email' => 'rahul@example.com', 'name' => 'Rahul']);
    $this->ticket = app(OpenTicket::class)->handle($this->customer, 'Help', 'Please help me.');

    $this->joinAsStaff = fn (string $channel) => $this->post('/broadcasting/auth', ['socket_id' => '1.1', 'channel_name' => "private-{$channel}"]);
    $this->joinAsCustomer = fn (string $channel, ?Organization $portal = null) => $this->post(
        route('portal.broadcasting.auth', $portal ?? $this->company),
        ['socket_id' => '1.1', 'channel_name' => "private-{$channel}"],
    );
});

test('staff can only listen to their own company', function () {
    $this->actingAs($this->agent);
    $other = Organization::factory()->create();

    ($this->joinAsStaff)("organizations.{$this->company->id}.tickets")->assertOk()->assertJsonStructure(['auth']);
    ($this->joinAsStaff)("organizations.{$other->id}.tickets")->assertForbidden();

    Membership::where('user_id', $this->agent->id)->delete();
    ($this->joinAsStaff)("organizations.{$this->company->id}.tickets")->assertForbidden();
});

test('customers can only listen to their own tickets', function () {
    $sara = Customer::create(['email' => 'sara@example.com']);
    app(CurrentCustomer::class)->signIn($this->customer);

    ($this->joinAsCustomer)("customers.{$this->customer->id}.tickets")->assertOk()->assertJsonStructure(['auth']);
    ($this->joinAsCustomer)("customers.{$sara->id}.tickets")->assertForbidden();
    ($this->joinAsCustomer)("organizations.{$this->company->id}.tickets")->assertForbidden();
});

test('a staff member cannot listen as a customer who has the same id', function () {
    $twin = Customer::forceCreate(['id' => 900_000, 'email' => 'twin@example.com']);
    $this->actingAs(User::factory()->create(['id' => $twin->id]));

    ($this->joinAsStaff)("customers.{$twin->id}.tickets")->assertForbidden();
});

test('visitors who are not signed in cannot listen', function () {
    ($this->joinAsStaff)("organizations.{$this->company->id}.tickets")->assertRedirect(route('login'));
    ($this->joinAsCustomer)("customers.{$this->customer->id}.tickets")->assertRedirect(route('portal.sign-in', $this->company));
});

test('a portal sign-in does not carry over to another company', function () {
    $other = Organization::factory()->create();
    app(CurrentCustomer::class)->signIn($this->customer);

    ($this->joinAsCustomer)("customers.{$this->customer->id}.tickets", $other)->assertRedirect(route('portal.sign-in', $other));
});

test('the live message contains nothing except the ticket number', function () {
    $event = new TicketChanged($this->ticket->number, $this->company->id, $this->customer->id);

    expect($event->broadcastWith())->toBe(['number' => $this->ticket->number])
        ->and(array_map(strval(...), $event->broadcastOn()))->toBe([
            "private-organizations.{$this->company->id}.tickets",
            "private-customers.{$this->customer->id}.tickets",
        ]);
});

test('each change is announced once', function (Closure $change) {
    Event::fake([TicketChanged::class]);

    $change->call($this);

    Event::assertDispatchedTimes(TicketChanged::class, 1);
})->with([
    'new ticket' => [fn () => app(OpenTicket::class)->handle($this->customer, 'Another', 'Hi')],
    'customer reply' => [fn () => app(ReplyAsCustomer::class)->handle($this->customer, $this->ticket->id, 'Hello?')],
    'agent reply' => [fn () => Livewire::actingAs($this->agent)->test('pages::tickets.show', ['number' => 1])->set('body', 'Hi')->call('reply')],
    'status change' => [fn () => Livewire::actingAs($this->agent)->test('pages::tickets.show', ['number' => 1])->call('changeStatus', 'resolved')],
]);

test('a new message appears on an open ticket page without losing what was typed', function () {
    $page = Livewire::actingAs($this->agent)->test('pages::tickets.show', ['number' => 1])->set('body', 'My half-written');
    app(ReplyAsCustomer::class)->handle($this->customer, $this->ticket->id, 'Extra detail');

    $page->call('ticketChanged', ['number' => 999])->assertDontSee('Extra detail');
    $page->call('ticketChanged', ['number' => 1])
        ->assertSee('Extra detail')
        ->assertDispatched('toast-show')
        ->assertSet('body', 'My half-written');
});

test('an unreachable live server is logged without failing the job', function () {
    Exceptions::fake();
    config(['broadcasting.connections.reverb.options' => ['host' => '127.0.0.1', 'port' => 1, 'scheme' => 'http', 'useTLS' => false]]);
    Broadcast::purge('reverb');

    dispatch_sync(new BroadcastEvent(new TicketChanged(1, $this->company->id, $this->customer->id)));

    Exceptions::assertReported(BroadcastException::class);
});

test('nothing is announced when a change is undone', function () {
    Event::fake([TicketChanged::class]);

    rescue(fn () => DB::transaction(function () {
        app(OpenTicket::class)->handle($this->customer, 'Undone', 'Hi');

        throw new RuntimeException;
    }), report: false);

    Event::assertNotDispatched(TicketChanged::class);
    expect(Ticket::count())->toBe(1);
});
