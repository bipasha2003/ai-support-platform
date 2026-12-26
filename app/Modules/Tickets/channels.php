<?php

use App\Models\User;
use App\Modules\Tickets\Models\Customer;
use Illuminate\Support\Facades\Broadcast;

// Staff and customers have separate IDs, so each channel also checks which kind of person is asking.
Broadcast::channel(
    'organizations.{organizationId}.tickets',
    fn (User|Customer $user, int $organizationId) => $user instanceof User
        && $user->organizations()->whereKey($organizationId)->exists(),
);

Broadcast::channel(
    'customers.{customerId}.tickets',
    fn (User|Customer $user, int $customerId) => $user instanceof Customer
        && $user->id === $customerId,
);
