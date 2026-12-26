<?php

use App\Modules\Tenancy\Support\CurrentOrganization;
use App\Modules\Tickets\Models\Customer;
use App\Modules\Tickets\Support\CurrentCustomer;
use App\Support\EmailCodes;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Get help')] #[Layout('layouts::portal')] class extends Component {
    public string $email = '';
    public string $code = '';

    /** The address the code went to. Locked, so it cannot be swapped before the code is checked. */
    #[Locked]
    public ?string $sentTo = null;

    public function sendCode(EmailCodes $codes, CurrentOrganization $current): void
    {
        $this->validate(['email' => 'required|string|email|max:255']);

        $email = Str::lower($this->email);

        if (! $codes->send($this->purpose($current), $email, $current->get()->name)) {
            $this->addError('email', __('Too many codes requested. Please try again in an hour.'));

            return;
        }

        $this->sentTo = $email;
        $this->reset('code');
    }

    public function signIn(EmailCodes $codes, CurrentOrganization $current, CurrentCustomer $customer): void
    {
        abort_if($this->sentTo === null, 422);
        $this->validate(['code' => 'required|digits:6']);

        if (! $codes->check($this->purpose($current), $this->sentTo, $this->code)) {
            $this->reset('code');
            $this->addError('code', __('That code is wrong or has expired. Check the newest email, or start again.'));

            return;
        }

        $customer->signIn(Customer::query()->firstOrCreate(['email' => $this->sentTo]));

        $this->redirectIntended(route('portal.tickets.index'));
    }

    public function startAgain(): void
    {
        $this->sentTo = null;
        $this->reset('code');
        $this->resetErrorBag();
    }

    private function purpose(CurrentOrganization $current): string
    {
        return 'portal-'.$current->id();
    }
}; ?>

<section class="mx-auto max-w-md space-y-6">
    @if ($sentTo)
        <x-auth-header :title="__('Enter your code')" :description="__('We emailed a 6-digit code to :email. It works for :minutes minutes.', ['email' => $sentTo, 'minutes' => EmailCodes::MINUTES_VALID])" />

        <form wire:submit="signIn" class="space-y-6" wire:key="code">
            <x-ui.code-input wire:model="code" required autofocus />
            <x-ui.button variant="primary" type="submit" class="w-full">{{ __('Continue') }}</x-ui.button>
        </form>

        <x-ui.button variant="quiet" size="sm" wire:click="startAgain">{{ __('Use a different email') }}</x-ui.button>
    @else
        <x-auth-header :title="__('How can we help?')" :description="__('Enter your email to ask a question or see your tickets. We send you a code, so there is no password to remember.')" />

        <form wire:submit="sendCode" class="space-y-6" wire:key="email">
            <x-ui.input wire:model="email" :label="__('Email address')" type="email" required autofocus autocomplete="email" />
            <x-ui.button variant="primary" type="submit" class="w-full">{{ __('Email me a code') }}</x-ui.button>
        </form>
    @endif
</section>
