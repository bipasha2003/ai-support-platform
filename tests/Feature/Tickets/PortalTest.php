<?php

use App\Mail\OneTimeCodeMail;
use App\Models\User;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tickets\Actions\OpenTicket;
use App\Modules\Tickets\Enums\TicketStatus;
use App\Modules\Tickets\Models\Customer;
use App\Modules\Tickets\Models\Ticket;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    Mail::fake();

    $this->company = Organization::factory()->withAdmin(User::factory()->create())->create();
    enterCompany($this->company);

    $this->requestCode = function (string $email): array {
        $page = Livewire::test('pages::portal.sign-in')->set('email', $email)->call('sendCode')->assertHasNoErrors()->assertSee('Enter your code');

        return [$page, Mail::queued(OneTimeCodeMail::class)->last()->code];
    };
    $this->signIn = function (string $email): Testable {
        [$page, $code] = ($this->requestCode)($email);

        return $page->set('code', $code)->call('signIn')->assertHasNoErrors();
    };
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

test('asking for a code does not create a customer', function () {
    [$page, $code] = ($this->requestCode)('Rahul@Example.com');
    expect(Customer::count())->toBe(0);

    $page->set('code', $code)->call('signIn');
    expect(Customer::sole()->email)->toBe('rahul@example.com');
});

test('a code works once', function () {
    [$page, $code] = ($this->requestCode)('rahul@example.com');

    $page->set('code', $code)->call('signIn')->assertRedirect(route('portal.tickets.index', $this->company));
    $page->set('code', $code)->call('signIn')->assertHasErrors('code');
});

test('a code from one company does not work in another', function () {
    [, $code] = ($this->requestCode)('rahul@example.com');
    $other = Organization::factory()->create();
    enterCompany($other);
    [$page, $otherCode] = ($this->requestCode)('rahul@example.com');

    if ($code === $otherCode) {
        $this->markTestSkipped('Both codes happened to be the same.');
    }

    $page->set('code', $code)->call('signIn')->assertHasErrors('code');
});

test('the address cannot be changed after the code was sent', function () {
    [$page] = ($this->requestCode)('rahul@example.com');

    $page->set('sentTo', 'sara@example.com');
})->throws(CannotUpdateLockedPropertyException::class);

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
