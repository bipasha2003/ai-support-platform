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
    <body class="grid min-h-dvh grid-rows-[auto_1fr_auto]">
        <header class="bg-counter text-white">
            <div class="mx-auto flex max-w-2xl items-center justify-between gap-4 px-6 py-3">
                <a href="{{ route('portal.tickets.index') }}" class="min-w-0 truncate py-2 font-sign text-2xl leading-none font-semibold" wire:navigate>
                    {{ __(':company help', ['company' => $company->name]) }}
                </a>
                @if ($customer)
                    <form method="POST" action="{{ route('portal.sign-out') }}">
                        @csrf
                        <button type="submit" class="min-h-11 cursor-pointer rounded-md px-3 font-medium hover:bg-white/10">{{ __('Sign out') }}</button>
                    </form>
                @endif
            </div>
        </header>
        <main class="px-6 py-10">
            <div class="mx-auto max-w-2xl">{{ $slot }}</div>
        </main>
        <footer class="px-6 py-6 text-center text-sm text-muted">{{ __('Help desk by :app', ['app' => config('app.name')]) }}</footer>
        @fluxScripts
    </body>
</html>
