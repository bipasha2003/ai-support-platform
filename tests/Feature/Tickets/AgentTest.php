<?php

use App\Models\User;
use App\Modules\Tenancy\Enums\Role;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tickets\Actions\OpenTicket;
use App\Modules\Tickets\Actions\ReplyAsCustomer;
use App\Modules\Tickets\Enums\AssignmentMode;
use App\Modules\Tickets\Enums\TicketPriority;
use App\Modules\Tickets\Enums\TicketStatus;
use App\Modules\Tickets\Exceptions\TicketRuleViolation;
use App\Modules\Tickets\Mail\AgentRepliedMail;
use App\Modules\Tickets\Models\Customer;
use App\Modules\Tickets\Models\Ticket;
use App\Modules\Tickets\Models\TicketSettings;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    Mail::fake();

    $this->admin = User::factory()->create(['name' => 'Priya']);
    $this->agent = User::factory()->create(['name' => 'Arjun']);
    $this->company = Organization::factory()->withAdmin($this->admin)->withMember($this->agent)->create();
    enterCompany($this->company);

    $this->membershipOf = fn (User $user) => Membership::where('user_id', $user->id)->sole();
    $this->customer = Customer::create(['email' => 'rahul@example.com', 'name' => 'Rahul']);
    $this->open = fn (string $subject = 'Help'): Ticket => app(OpenTicket::class)->handle($this->customer, $subject, 'Please help me.');
    $this->pageFor = fn (Ticket $ticket, ?User $user = null): Testable => Livewire::actingAs($user ?? $this->agent)
        ->test('pages::tickets.show', ['number' => $ticket->number]);
    $this->history = fn (Ticket $ticket) => $ticket->events()->oldest('id')->get()->map->description()->all();
});

test('ticket numbers count up separately in each company', function () {
    $other = Organization::factory()->create();

    expect([($this->open)()->number, ($this->open)()->number])->toBe([1, 2])
        ->and(inCompany($other, fn () => app(OpenTicket::class)->handle(Customer::create(['email' => 'a@example.com']), 'Hi', 'Hi')->number))->toBe(1);
});

test('a first reply takes the ticket, waits for the customer and emails them', function () {
    $ticket = ($this->open)();

    ($this->pageFor)($ticket)->set('body', 'Yes, within 15 days.')->call('reply')->assertHasNoErrors()->assertSet('body', '');

    expect($ticket->refresh())
        ->status->toBe(TicketStatus::Pending)
        ->assigned_membership_id->toBe(($this->membershipOf)($this->agent)->id)
        ->and(($this->history)($ticket))->toBe([
            'Rahul opened the ticket',
            'Arjun took the ticket',
            'Arjun changed the status to Waiting for customer',
        ]);

    Mail::assertQueued(AgentRepliedMail::class, 'rahul@example.com');
});

test('an agent can reply and resolve in one step', function () {
    $ticket = ($this->open)();

    ($this->pageFor)($ticket)->set('body', 'Done.')->call('reply', true);

    expect($ticket->refresh()->status)->toBe(TicketStatus::Resolved);
});

test('a reply is held back when a newer message has arrived', function () {
    $ticket = ($this->open)();
    $first = ($this->pageFor)($ticket)->set('body', 'My answer');
    $second = ($this->pageFor)($ticket, $this->admin)->set('body', 'Another answer');

    $first->call('reply')->assertHasNoErrors();

    // The text is kept and the newer message is now on screen, so a second press sends it.
    $second->call('reply')->assertHasErrors('body')->assertSet('body', 'Another answer')->assertSee('My answer');
    expect($ticket->messages()->count())->toBe(2);

    $second->call('reply')->assertHasNoErrors();
    expect($ticket->messages()->count())->toBe(3);
});

test('a customer reply puts the ticket back in the open list', function () {
    $ticket = ($this->open)();
    ($this->pageFor)($ticket)->set('body', 'Which size?')->call('reply');

    app(ReplyAsCustomer::class)->handle($this->customer, $ticket->id, 'Size 9');

    expect($ticket->refresh()->status)->toBe(TicketStatus::Open);
});

test('only allowed status changes work', function (TicketStatus $from, TicketStatus $to, bool $allowed) {
    $ticket = ($this->open)();
    $ticket->update(['status' => $from]);

    $change = fn () => $ticket->moveTo($to, 'Arjun');

    $allowed ? $change() : expect($change)->toThrow(TicketRuleViolation::class);
    expect($ticket->refresh()->status)->toBe($allowed ? $to : $from);
})->with([
    'resolve an open ticket' => [TicketStatus::Open, TicketStatus::Resolved, true],
    'reopen a resolved ticket' => [TicketStatus::Resolved, TicketStatus::Open, true],
    'wait on a resolved ticket' => [TicketStatus::Resolved, TicketStatus::Pending, false],
    'reopen a closed ticket' => [TicketStatus::Closed, TicketStatus::Open, false],
]);

test('nobody can reply to a closed ticket', function () {
    $ticket = ($this->open)();
    $page = ($this->pageFor)($ticket)->set('body', 'Too late');
    $ticket->moveTo(TicketStatus::Closed, 'Priya');

    $page->call('reply')->assertHasErrors('body');
    expect($ticket->messages()->count())->toBe(1);
});

test('agents can change priority, assignee and status, and each change is recorded', function () {
    $ticket = ($this->open)();

    ($this->pageFor)($ticket)
        ->call('changePriority', 'high')
        ->call('changePriority', 'high')
        ->call('assign', ($this->membershipOf)($this->admin)->id)
        ->call('assign', null)
        ->call('changeStatus', 'closed');

    expect($ticket->refresh()->priority)->toBe(TicketPriority::High)
        ->and(($this->history)($ticket))->toBe([
            'Rahul opened the ticket',
            'Arjun changed the priority to High',
            'Arjun assigned the ticket to Priya',
            'Arjun removed the assignee',
            'Arjun changed the status to Closed',
        ]);
});

test('the inbox filters by status and assignee', function () {
    ($this->open)('Unassigned one');
    $mine = ($this->open)('Assigned to me');
    $mine->assignTo(($this->membershipOf)($this->agent), 'Priya');
    ($this->open)('Finished')->moveTo(TicketStatus::Resolved, 'Priya');

    Livewire::actingAs($this->agent)->test('pages::tickets.inbox')
        ->assertSee(['Unassigned one', 'Assigned to me'])->assertDontSee('Finished')
        ->set('assignee', 'me')->assertSee('Assigned to me')->assertDontSee('Unassigned one')
        ->set('assignee', 'nobody')->assertSee('Unassigned one')->assertDontSee('Assigned to me')
        ->set('assignee', 'anyone')->set('status', 'resolved')->assertSee('Finished')->assertDontSee('Unassigned one')
        ->set('status', 'all')->assertSee(['Finished', 'Unassigned one']);
});

test('new tickets can go to the least busy agent', function () {
    $second = User::factory()->create();
    $membership = Membership::create(['user_id' => $second->id, 'role' => Role::Agent]);
    $first = ($this->membershipOf)($this->agent);

    Livewire::actingAs($this->admin)->test('pages::tickets.inbox')->set('assignmentMode', 'least_busy');

    $assignees = collect(range(1, 3))->map(fn () => ($this->open)()->assigned_membership_id);
    expect($assignees->all())->toBe([$first->id, $membership->id, $first->id]);

    // Resolved tickets no longer count as work.
    Ticket::where('assigned_membership_id', $first->id)->update(['status' => TicketStatus::Resolved]);
    expect(($this->open)()->assigned_membership_id)->toBe($first->id);
});

test('only admins can change how tickets are assigned', function () {
    Livewire::actingAs($this->agent)->test('pages::tickets.inbox')
        ->assertDontSee('Assign to the least busy agent')
        ->set('assignmentMode', 'least_busy')
        ->assertForbidden();

    expect(TicketSettings::assignmentMode())->toBe(AssignmentMode::Manual);
});

test('tickets and messages survive when their agent leaves the team', function () {
    $ticket = ($this->open)();
    ($this->pageFor)($ticket)->set('body', 'My answer')->call('reply');

    ($this->membershipOf)($this->agent)->delete();

    expect($ticket->refresh()->assigned_membership_id)->toBeNull()
        ->and($ticket->messages()->latest('id')->first()->author_name)->toBe('Arjun');
});

test('staff of another company cannot see or be given a ticket', function () {
    $ticket = ($this->open)();
    $stranger = User::factory()->create();
    $other = Organization::factory()->withAdmin($stranger)->create();
    $foreign = inCompany($other, fn () => Membership::sole());

    ($this->pageFor)($ticket)->call('assign', $foreign->id)->assertNotFound();
    expect($ticket->refresh()->assigned_membership_id)->toBeNull();

    $this->actingAs($stranger);
    $this->get("/o/{$this->company->slug}/tickets/{$ticket->number}")->assertNotFound();
    $this->get("/o/{$other->slug}/tickets/{$ticket->number}")->assertNotFound();
    $this->get("/o/{$other->slug}/tickets")->assertOk()->assertDontSee('Help me');
});

test('the database refuses a ticket assigned to another company', function () {
    $ticket = ($this->open)();
    $other = Organization::factory()->withAdmin(User::factory()->create())->create();
    $foreign = inCompany($other, fn () => Membership::sole());

    DB::table('tickets')->where('id', $ticket->id)->update(['assigned_membership_id' => $foreign->id]);
})->throws(QueryException::class, 'tickets_membership_same_organization');
