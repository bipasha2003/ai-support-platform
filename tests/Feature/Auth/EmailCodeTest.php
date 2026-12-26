<?php

use App\Mail\OneTimeCodeMail;
use App\Models\User;
use App\Support\EmailCodes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    Mail::fake();
    $this->codes = app(EmailCodes::class);
    $this->send = function (string $purpose = 'test', string $email = 'a@example.com'): string {
        expect($this->codes->send($purpose, $email, 'Nextup'))->toBeTrue();

        return Mail::queued(OneTimeCodeMail::class)->last()->code;
    };
    $this->wrong = fn (string $code) => $code === '000000' ? '111111' : '000000';
});

test('a code has six digits and works once, whatever the letter case of the address', function () {
    $code = ($this->send)(email: 'A@Example.com');

    expect($code)->toMatch('/^\d{6}$/')
        ->and($this->codes->check('test', 'a@example.com', $code))->toBeTrue()
        ->and($this->codes->check('test', 'a@example.com', $code))->toBeFalse();
});

test('a code stops working after five wrong guesses', function () {
    $code = ($this->send)();

    foreach (range(1, 5) as $ignored) {
        expect($this->codes->check('test', 'a@example.com', ($this->wrong)($code)))->toBeFalse();
    }

    expect($this->codes->check('test', 'a@example.com', $code))->toBeFalse();
});

test('a code expires after ten minutes', function () {
    $code = ($this->send)();
    $this->travel(11)->minutes();

    expect($this->codes->check('test', 'a@example.com', $code))->toBeFalse();
});

test('a new code replaces the old one', function () {
    $old = ($this->send)();
    $new = ($this->send)();

    expect($this->codes->check('test', 'a@example.com', $new))->toBeTrue()
        ->and($this->codes->check('test', 'a@example.com', $old))->toBeFalse();
});

test('codes are limited per address', function () {
    foreach (range(1, 5) as $ignored) {
        ($this->send)();
    }

    expect($this->codes->send('test', 'A@example.com', 'Nextup'))->toBeFalse();
});

test('the code itself is never stored', function () {
    $code = ($this->send)();

    expect(Cache::get('test:'.hash('sha256', 'a@example.com').':hash'))->toBeString()->not->toContain($code);
});

test('a new staff member confirms their email with a code', function () {
    $this->post(route('register.store'), ['name' => 'Asha', 'email' => 'asha@example.com', 'password' => 'password', 'password_confirmation' => 'password']);
    $user = User::sole();
    $code = Mail::queued(OneTimeCodeMail::class)->sole()->code;

    $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
    $this->get(route('verification.notice'))->assertOk()->assertSee('asha@example.com');

    $page = Livewire::actingAs($user)->test('pages::auth.verify-code');
    $page->set('code', ($this->wrong)($code))->call('confirm')->assertHasErrors('code');
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();

    $page->set('code', $code)->call('confirm')->assertHasNoErrors();
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});
