<?php

use App\Modules\Tenancy\Support\CurrentOrganization;
use App\Modules\Tickets\Mail\SignInMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Title('Sign in')] #[Layout('layouts::portal')] class extends Component {
    #[Validate('required|string|email|max:255')]
    public string $email = '';

    public bool $sent = false;

    public function send(CurrentOrganization $current): void
    {
        $this->validate();

        $company = $current->get();
        $email = Str::lower($this->email);

        // Per address, so nobody's inbox can be flooded. Per IP, so nobody can try many addresses.
        $limits = ["portal-link:{$company->id}:{$email}" => 5, 'portal-link:'.request()->ip() => 20];

        foreach ($limits as $key => $maximum) {
            if (RateLimiter::tooManyAttempts($key, $maximum)) {
                $this->addError('email', __('Too many requests. Please try again in an hour.'));

                return;
            }
        }

        foreach (array_keys($limits) as $key) {
            RateLimiter::hit($key, decaySeconds: 3600);
        }

        Mail::to($email)->queue(new SignInMail($company->name, URL::temporarySignedRoute(
            'portal.sign-in.confirm',
            now()->addMinutes(SignInMail::MINUTES_VALID),
            ['organization' => $company, 'email' => $email],
        )));

        $this->sent = true;
    }
}; ?>

<section class="mx-auto max-w-sm space-y-6">
    @if ($sent)
        <flux:heading size="xl" level="1">{{ __('Check your email') }}</flux:heading>
        <flux:text>{{ __('We sent a sign-in link to :email. It works once, for :minutes minutes.', ['email' => $email, 'minutes' => SignInMail::MINUTES_VALID]) }}</flux:text>
        <flux:button wire:click="$set('sent', false)">{{ __('Use a different address') }}</flux:button>
    @else
        <div>
            <flux:heading size="xl" level="1">{{ __('How can we help?') }}</flux:heading>
            <flux:subheading>{{ __('Enter your email and we will send you a sign-in link. No password needed.') }}</flux:subheading>
        </div>

        @if (session('link-used'))
            <flux:callout variant="warning" icon="exclamation-triangle" :heading="__('That link was already used. Request a new one below.')" />
        @endif

        <form wire:submit="send" class="space-y-6">
            <flux:input wire:model="email" :label="__('Email address')" type="email" required autofocus autocomplete="email" />
            <flux:button variant="primary" type="submit" class="w-full">{{ __('Send sign-in link') }}</flux:button>
        </form>
    @endif
</section>
