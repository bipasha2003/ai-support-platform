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
    <body class="flex min-h-dvh flex-col">
        <header class="border-b border-line">
            <div class="mx-auto flex max-w-2xl items-center justify-between gap-4 px-5 py-2.5">
                <a href="{{ route('portal.tickets.index') }}" class="min-w-0 truncate py-1.5 text-lg font-semibold" wire:navigate>{{ $company->name }}</a>
                @if ($customer)
                    <form method="POST" action="{{ route('portal.sign-out') }}">
                        @csrf
                        <x-ui.button type="submit" variant="quiet" size="sm">{{ __('Sign out') }}</x-ui.button>
                    </form>
                @endif
            </div>
        </header>
        <main class="flex-1 px-5 py-8">
            <div class="mx-auto max-w-2xl">{{ $slot }}</div>
        </main>
        <footer class="px-5 py-5 text-center text-sm text-muted">{{ __('Help desk by :app', ['app' => config('app.name')]) }}</footer>
        @fluxScripts
    </body>
</html>
