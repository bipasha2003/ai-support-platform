@php
    $company = app(\App\Modules\Tenancy\Support\CurrentOrganization::class)->get();
    $customer = app(\App\Modules\Tickets\Support\CurrentCustomer::class)->get();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
        @if ($customer)
            <meta name="broadcast-auth" content="{{ route('portal.broadcasting.auth') }}" />
        @endif
    </head>
    <body class="min-h-screen bg-white text-zinc-800 dark:bg-zinc-800 dark:text-white">
        <header class="border-b border-zinc-200 dark:border-zinc-700">
            <div class="mx-auto flex max-w-2xl items-center justify-between gap-4 px-6 py-4">
                <a href="{{ route('portal.tickets.index') }}" class="min-w-0 truncate font-semibold" wire:navigate>
                    {{ __(':company support', ['company' => $company->name]) }}
                </a>

                @if ($customer)
                    <form method="POST" action="{{ route('portal.sign-out') }}">
                        @csrf
                        <flux:button type="submit" size="sm" variant="ghost">{{ __('Sign out') }}</flux:button>
                    </form>
                @endif
            </div>
        </header>

        <main class="mx-auto max-w-2xl px-6 py-10">
            {{ $slot }}
        </main>

        @fluxScripts
    </body>
</html>
