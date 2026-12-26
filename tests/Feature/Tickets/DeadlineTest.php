<?php

use App\Models\User;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\Support\CurrentOrganization;
use App\Modules\Tickets\Actions\OpenTicket;
use App\Modules\Tickets\Actions\ReplyAsAgent;
use App\Modules\Tickets\Enums\TicketStatus;
use App\Modules\Tickets\Mail\TicketOverdueMail;
use App\Modules\Tickets\Models\Customer;
use App\Modules\Tickets\Models\Ticket;
use App\Modules\Tickets\Models\TicketSettings;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    Mail::fake();
    $this->freezeSecond();

    $this->admin = User::factory()->create();
    $this->agent = User::factory()->create();
    $this->company = Organization::factory()->withAdmin($this->admin)->withMember($this->agent)->create();
    enterCompany($this->company);

    $this->open = fn (): Ticket => app(OpenTicket::class)->handle(Customer::firstOrCreate(['email' => 'rahul@example.com']), 'Help', 'Please help me.');
    // The scheduler runs without a company.
    $this->escalate = function (): void {
        app(CurrentOrganization::class)->clear();
        $this->artisan('tickets:escalate-overdue')->assertSuccessful();
        enterCompany($this->company);
    };
});

test('an overdue ticket alerts the admins exactly once', function () {
    $ticket = ($this->open)();
    expect($ticket->first_response_due_at->equalTo(now()->addHours(2)))->toBeTrue();

    $this->travel(119)->minutes();
    ($this->escalate)();
    Mail::assertNotQueued(TicketOverdueMail::class);

    $this->travel(2)->minutes();
    ($this->escalate)();
    ($this->escalate)();

    Mail::assertQueuedCount(1);
    Mail::assertQueued(TicketOverdueMail::class, $this->admin->email);
    expect($ticket->refresh()->escalated_at)->not->toBeNull()
        ->and($ticket->events()->latest('id')->first()->description())->toContain('deadline');
});

test('answered and finished tickets are not overdue', function () {
    $answered = ($this->open)();
    app(ReplyAsAgent::class)->handle(Membership::firstWhere('user_id', $this->agent->id), $answered->id, 'Hi', (int) $answered->messages()->max('id'));
    ($this->open)()->moveTo(TicketStatus::Closed, 'Priya');

    $this->travel(1)->days();
    ($this->escalate)();

    Mail::assertNotQueued(TicketOverdueMail::class);
    expect($answered->refresh()->first_responded_at)->not->toBeNull();
});

test('each company only hears about its own tickets', function () {
    ($this->open)();
    $otherAdmin = User::factory()->create();
    $other = Organization::factory()->withAdmin($otherAdmin)->create();
    inCompany($other, fn () => ($this->open)());

    $this->travel(3)->hours();
    ($this->escalate)();

    Mail::assertQueuedCount(2);
    Mail::assertQueued(TicketOverdueMail::class, fn ($mail) => $mail->hasTo($otherAdmin->email) && str_contains($mail->url, "/o/{$other->slug}/"));
    Mail::assertQueued(TicketOverdueMail::class, fn ($mail) => $mail->hasTo($this->admin->email) && str_contains($mail->url, "/o/{$this->company->slug}/"));
});

test('a company can change or remove its deadline', function () {
    $settings = Livewire::actingAs($this->admin)->test('pages::tickets.settings');

    $settings->set('firstResponseMinutes', 30)->call('save')->assertHasNoErrors();
    expect(($this->open)()->first_response_due_at->equalTo(now()->addMinutes(30)))->toBeTrue();

    $settings->set('firstResponseMinutes', 0)->call('save');
    expect(($this->open)()->first_response_due_at)->toBeNull()
        ->and(TicketSettings::current()->first_response_minutes)->toBeNull();

    $settings->set('firstResponseMinutes', 7)->call('save')->assertHasErrors('firstResponseMinutes');
});
