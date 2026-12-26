<?php

use App\Models\User;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tickets\Actions\OpenTicket;
use App\Modules\Tickets\Enums\TicketStatus;
use App\Modules\Tickets\Mail\SignInMail;
use App\Modules\Tickets\Models\Customer;
use App\Modules\Tickets\Models\Ticket;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    Mail::fake();

    $this->company = Organization::factory()->withAdmin(User::factory()->create())->create();
    enterCompany($this->company);

    $this->requestLink = function (string $email): string {
        Livewire::test('pages::portal.sign-in')->set('email', $email)->call('send')->assertHasNoErrors()->assertSee('Check your email');

        return Mail::queued(SignInMail::class)->last()->url;
    };
    $this->signIn = fn (string $email) => $this->post(($this->requestLink)($email));
    $this->openTicketFor = fn (string $email, string $subject = 'Help'): Ticket => app(OpenTicket::class)
        ->handle(Customer::firstOrCreate(['email' => $email]), $subject, 'Please help me.');
});

test('visitors must sign in first and then return to the page they wanted', function () {
    $ticket = ($this->openTicketFor)('rahul@example.com');
    $url = route('portal.tickets.show', [$this->company, $ticket->number]);

    $this->get($url)->assertRedirect(route('portal.sign-in', $this->company));

    ($this->signIn)('rahul@example.com')->assertRedirect($url);
    $this->get($url)->assertOk()->assertSee('Please help me.');
});

test('opening the link does not sign in until the button is pressed', function () {
    $link = ($this->requestLink)('Rahul@Example.com');

    $this->get($link)->assertOk()->assertSee('rahul@example.com');
    expect(Customer::count())->toBe(0);

    $this->post($link)->assertRedirect(route('portal.tickets.index', $this->company));
    expect(Customer::sole()->email)->toBe('rahul@example.com');
});

test('a link works once', function () {
    $link = ($this->requestLink)('rahul@example.com');

    $this->post($link)->assertRedirect(route('portal.tickets.index', $this->company));
    $this->post(route('portal.sign-out', $this->company));
    $this->post($link)->assertRedirect(route('portal.sign-in', $this->company));
    $this->get(route('portal.tickets.index', $this->company))->assertRedirect(route('portal.sign-in', $this->company));
});

test('expired and changed links are refused', function () {
    $link = ($this->requestLink)('rahul@example.com');

    $this->post(str_replace('rahul', 'someone-else', $link))->assertForbidden();

    $other = Organization::factory()->create();
    $this->post(str_replace("/help/{$this->company->slug}/", "/help/{$other->slug}/", $link))->assertForbidden();

    $this->travel(31)->minutes();
    $this->post($link)->assertForbidden();
});

test('sign-in emails are limited per address', function () {
    foreach (range(1, 5) as $ignored) {
        ($this->requestLink)('rahul@example.com');
    }

    Livewire::test('pages::portal.sign-in')->set('email', 'RAHUL@example.com')->call('send')->assertHasErrors('email');
});

test('a customer can open a ticket and reply to it', function () {
    ($this->signIn)('rahul@example.com');

    Livewire::test('pages::portal.new-ticket')
        ->set('name', 'Rahul Verma')
        ->set('subject', 'Shoes do not fit')
        ->set('body', 'Can I return them?')
        ->call('open')
        ->assertRedirect(route('portal.tickets.show', [$this->company, 1]));

    Livewire::test('pages::portal.ticket', ['number' => 1])
        ->assertSee('Can I return them?')
        ->set('body', 'They are size 9.')
        ->call('reply')
        ->assertHasNoErrors()
        ->assertSee('They are size 9.');

    expect(Ticket::sole()->messages()->pluck('author_name')->all())->toBe(['Rahul Verma', 'Rahul Verma']);
});

test('customers only see their own tickets', function () {
    ($this->openTicketFor)('rahul@example.com', 'Mine');
    $other = ($this->openTicketFor)('sara@example.com', 'Private to Sara');
    ($this->signIn)('rahul@example.com');

    $this->get(route('portal.tickets.index', $this->company))->assertSee('Mine')->assertDontSee('Private to Sara');
    $this->get(route('portal.tickets.show', [$this->company, $other->number]))->assertNotFound();
});

test('signing in to one company does not sign in to another', function () {
    $other = Organization::factory()->create();
    inCompany($other, fn () => ($this->openTicketFor)('rahul@example.com'));
    ($this->signIn)('rahul@example.com');

    $this->get(route('portal.tickets.index', $this->company))->assertOk();
    $this->get(route('portal.tickets.index', $other))->assertRedirect(route('portal.sign-in', $other));
});

test('customers cannot open staff pages', function () {
    $ticket = ($this->openTicketFor)('rahul@example.com');
    ($this->signIn)('rahul@example.com');

    $this->get(route('tickets.show', [$this->company, $ticket->number]))->assertRedirect(route('login'));
});

test('replying to a resolved ticket reopens it, but a closed one stays closed', function () {
    $ticket = ($this->openTicketFor)('rahul@example.com');
    ($this->signIn)('rahul@example.com');
    $page = Livewire::test('pages::portal.ticket', ['number' => $ticket->number]);

    $ticket->moveTo(TicketStatus::Resolved, 'Agent');
    $page->set('body', 'Still broken')->call('reply')->assertHasNoErrors();
    expect($ticket->refresh()->status)->toBe(TicketStatus::Open);

    $ticket->moveTo(TicketStatus::Closed, 'Agent');
    $page->set('body', 'One more thing')->call('reply')->assertHasErrors('body');
    expect($ticket->messages()->count())->toBe(2);
});

test('message text is never treated as html', function () {
    ($this->signIn)('rahul@example.com');
    app(OpenTicket::class)->handle(Customer::sole(), 'Hi', '<script>alert(1)</script>');

    $this->get(route('portal.tickets.show', [$this->company, 1]))
        ->assertSee('<script>alert(1)</script>')
        ->assertDontSee('<script>alert(1)</script>', escape: false);
});

test('impossible ticket numbers are not found', function (string $number) {
    ($this->signIn)('rahul@example.com');

    $this->get("/help/{$this->company->slug}/tickets/{$number}")->assertNotFound();
})->with(['0', '999', '99999999999999999999', 'abc']);
