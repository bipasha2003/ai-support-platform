@php
    $current = app(\App\Modules\Tenancy\Support\CurrentOrganization::class);
    $company = $current->isSet() ? $current->get() : null;
    $user = auth()->user();
    $links = $company ? [
        ['organizations.show', 'organizations.show', 'home', __('Overview')],
        ['tickets.index', 'tickets.index|tickets.show', 'inbox', __('Tickets')],
        ['articles.index', 'articles.*', 'book-open', __('Help articles')],
        ['team.index', 'team.*', 'users', __('Team')],
        ...($user->can('manageSettings', $company) ? [['tickets.settings', 'tickets.settings', 'adjustments-horizontal', __('Ticket settings')]] : []),
    ] : [];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
        <meta name="broadcast-auth" content="{{ url('broadcasting/auth') }}" />
    </head>
    <body class="min-h-dvh lg:grid lg:grid-cols-[15rem_minmax(0,1fr)]" x-data="{ menu: false }" x-on:keydown.escape="menu = false">
        <a href="#main" class="sr-only z-50 rounded-md bg-stub p-3 text-on-stub focus:not-sr-only focus:fixed focus:top-3 focus:left-3">{{ __('Skip to content') }}</a>

        <header class="flex items-center justify-between bg-counter px-5 py-3 text-white lg:hidden">
            <x-brand :href="route('dashboard')" wire:navigate />
            <button type="button" class="grid size-11 cursor-pointer place-content-center rounded-md hover:bg-white/10" x-on:click="menu = ! menu" x-bind:aria-expanded="menu" aria-controls="menu" aria-label="{{ __('Menu') }}">
                <flux:icon name="bars-3" />
            </button>
        </header>

        <div id="menu" x-bind:class="menu ? 'flex' : 'max-lg:hidden'" class="flex-col gap-1 bg-counter px-3 pt-2 pb-4 text-white max-lg:border-t max-lg:border-counter-line lg:sticky lg:top-0 lg:flex lg:h-dvh lg:pt-6">
            <x-brand :href="route('dashboard')" class="mb-6 px-3 max-lg:hidden" wire:navigate />

            @if ($company)
                <p class="truncate px-3 pb-2 font-medium text-white/75">{{ $company->name }}</p>
                <nav aria-label="{{ $company->name }}" class="grid gap-1">
                    @foreach ($links as [$route, $pattern, $icon, $label])
                        @php($active = request()->routeIs(...explode('|', $pattern)))
                        <a href="{{ route($route) }}" wire:navigate @if ($active) aria-current="page" @endif @class([
                            'flex min-h-11 items-center gap-3 rounded-md px-3 font-medium',
                            'bg-white/15' => $active,
                            'hover:bg-white/10' => ! $active,
                        ])>
                            <flux:icon :name="$icon" class="size-5" />
                            {{ $label }}
                        </a>
                    @endforeach
                </nav>
            @elseif (! request()->routeIs('dashboard', 'organizations.create'))
                <a href="{{ route('dashboard') }}" wire:navigate class="flex min-h-11 items-center gap-3 rounded-md px-3 font-medium hover:bg-white/10">
                    <flux:icon name="arrow-left" class="size-5" />
                    {{ __('Back to your company') }}
                </a>
            @endif

            <div class="mt-auto pt-4">
                <x-ui.menu :label="__('Your account')" up class="w-full">
                    <x-slot:trigger>
                        <button type="button" class="flex min-h-12 w-full cursor-pointer items-center gap-3 rounded-md px-3 text-start hover:bg-white/10" data-test="sidebar-menu-button">
                            <span class="min-w-0 flex-1 truncate font-medium">{{ $user->name }}</span>
                            <flux:icon name="chevron-up-down" class="size-5 shrink-0" />
                        </button>
                    </x-slot:trigger>
                    <x-ui.menu-item :href="route('dashboard')" wire:navigate>{{ __('Switch company') }}</x-ui.menu-item>
                    <x-ui.menu-item :href="route('profile.edit')" wire:navigate>{{ __('Your settings') }}</x-ui.menu-item>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-ui.menu-item type="submit" data-test="logout-button">{{ __('Log out') }}</x-ui.menu-item>
                    </form>
                </x-ui.menu>
            </div>
        </div>

        <main id="main" class="min-w-0 px-5 py-8 sm:px-8 lg:px-10">
            <div class="mx-auto max-w-5xl">{{ $slot }}</div>
        </main>

        @persist('toast')
            <flux:toast.group><flux:toast /></flux:toast.group>
        @endpersist
        @fluxScripts
    </body>
</html>
