<?php

namespace App\Modules\Tickets\Support;

use App\Modules\Tenancy\Support\CurrentOrganization;
use App\Modules\Tickets\Models\Customer;
use Illuminate\Contracts\Session\Session;

/**
 * The customer signed in to the current company's help portal.
 *
 * Kept apart from staff logins, and stored per company, so signing in to one
 * company's portal never signs anyone in to another.
 */
class CurrentCustomer
{
    public function __construct(private Session $session, private CurrentOrganization $current) {}

    public function get(): ?Customer
    {
        $id = $this->session->get($this->key());

        return is_int($id) ? Customer::query()->find($id) : null;
    }

    public function signIn(Customer $customer): void
    {
        // A new session ID stops an attacker from reusing one they planted earlier.
        $this->session->regenerate();
        $this->session->put($this->key(), $customer->id);
    }

    public function signOut(): void
    {
        $this->session->forget($this->key());
        $this->session->regenerate();
    }

    private function key(): string
    {
        return 'portal.customer.'.$this->current->id();
    }
}
