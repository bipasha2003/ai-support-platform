@props(['status', 'forCustomer' => false])

<x-ui.badge :tone="$status->tone()" {{ $attributes }}>{{ $forCustomer ? $status->customerLabel() : $status->label() }}</x-ui.badge>
