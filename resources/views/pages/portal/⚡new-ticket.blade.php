<?php

use App\Modules\Tickets\Actions\OpenTicket;
use App\Modules\Tickets\Support\CurrentCustomer;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Title('New ticket')] #[Layout('layouts::portal')] class extends Component {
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

<section class="space-y-6">
    <flux:heading size="xl" level="1">{{ __('New ticket') }}</flux:heading>

    <form wire:submit="open" class="space-y-6">
        <flux:input wire:model="name" :label="__('Your name')" required maxlength="100" autocomplete="name" />
        <flux:input wire:model="subject" :label="__('Subject')" required maxlength="150" />
        <flux:textarea wire:model="body" :label="__('What do you need help with?')" rows="7" required maxlength="10000" />
        <flux:button variant="primary" type="submit">{{ __('Open ticket') }}</flux:button>
    </form>
</section>
