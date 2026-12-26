<?php

use App\Support\EmailCodes;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component {
    #[Validate('required|digits:6')]
    public string $code = '';

    public bool $resent = false;

    public function confirm(EmailCodes $codes): void
    {
        $this->validate();
        $user = Auth::user();

        if (! $codes->check('verify-account', $user->email, $this->code)) {
            $this->reset('code');
            $this->addError('code', __('That code is wrong or has expired. Check the newest email, or send a new code.'));

            return;
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        $this->redirectIntended(route('dashboard', absolute: false));
    }

    public function resend(EmailCodes $codes): void
    {
        $this->resetErrorBag();
        $this->resent = $codes->send('verify-account', Auth::user()->email, config('app.name'));

        if (! $this->resent) {
            $this->addError('code', __('Too many codes requested. Please try again in an hour.'));
        }
    }
}; ?>

<section class="space-y-6">
    <x-auth-header :title="__('Enter your code')" :description="__('We emailed a 6-digit code to :email. It works for :minutes minutes.', ['email' => auth()->user()->email, 'minutes' => EmailCodes::MINUTES_VALID])" />

    @if ($resent)
        <x-ui.notice tone="good" icon="check-circle">{{ __('New code sent. Older codes no longer work.') }}</x-ui.notice>
    @endif

    <form wire:submit="confirm" class="space-y-6">
        <x-ui.code-input wire:model="code" required autofocus />
        <x-ui.button variant="primary" type="submit" class="w-full">{{ __('Confirm email') }}</x-ui.button>
    </form>

    <div class="flex flex-wrap items-center gap-2">
        <x-ui.button variant="quiet" size="sm" wire:click="resend">{{ __('Send a new code') }}</x-ui.button>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ui.button variant="quiet" size="sm" type="submit" data-test="logout-button">{{ __('Log out') }}</x-ui.button>
        </form>
    </div>
</section>
