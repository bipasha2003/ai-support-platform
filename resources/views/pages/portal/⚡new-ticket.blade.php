<?php

use App\Modules\Tickets\Actions\OpenTicket;
use App\Modules\Tickets\Support\CurrentCustomer;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Title('Ask a question')] #[Layout('layouts::portal')] class extends Component {
    #[Validate('required|string|max:100')]
    public string $name = '';

    #[Validate('required|string|max:150')]
    public string $subject = '';

    #[Validate('required|string|max:10000')]
    public string $body = '';

    public function mount(CurrentCustomer $current): void
    {
        $this->name = $current->get()->name ?? '';
    }

    public function open(CurrentCustomer $current, OpenTicket $open): void
    {
        $this->validate();

        $customer = $current->get();
        $key = "open-ticket:{$customer->id}";

        if (RateLimiter::tooManyAttempts($key, maxAttempts: 10)) {
            $this->addError('body', __('You have opened many tickets in the last hour. Please try again later.'));

            return;
        }

        RateLimiter::hit($key, decaySeconds: 3600);

        $customer->update(['name' => $this->name]);
        $ticket = $open->handle($customer, $this->subject, $this->body);

        $this->redirectRoute('portal.tickets.show', $ticket->number, navigate: true);
    }
}; ?>

<section class="space-y-8">
    <x-ui.page-header :title="__('Ask a question')" :back="route('portal.tickets.index')" :back-label="__('Your tickets')" />

    <form wire:submit="open" class="space-y-6">
        <x-ui.input wire:model="name" :label="__('Your name')" required maxlength="100" autocomplete="name" />
        <x-ui.input wire:model="subject" :label="__('What is it about?')" required maxlength="150" />
        <x-ui.textarea wire:model="body" :label="__('Your question')" :hint="__('Include details such as an order number if you have one.')" rows="7" required maxlength="10000" />
        <x-ui.button variant="primary" type="submit">{{ __('Send question') }}</x-ui.button>
    </form>
</section>
