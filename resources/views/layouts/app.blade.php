@php
    $current = app(\App\Modules\Tenancy\Support\CurrentOrganization::class);
    $company = $current->isSet() ? $current->get() : null;
    $user = auth()->user();
    $waiting = $company ? \App\Modules\Tickets\Models\Ticket::query()->where('status', \App\Modules\Tickets\Enums\TicketStatus::Open)->count() : 0;
    $links = $company ? [
        ['organizations.show', 'organizations.show', 'home', __('Overview')],
        ['tickets.index', 'tickets.index|tickets.show', 'inbox', __('Tickets')],
        ['articles.index', 'articles.*', 'book-open', __('Help articles')],
        ['team.index', 'team.*', 'users', __('Team')],
        ...($user->can('manageSettings', $company) ? [['tickets.settings', 'tickets.settings', 'adjustments-horizontal', __('Ticket settings')]] : []),
        ...($user->can('manageIntegrations', $company) ? [['integrations.index', 'integrations.*', 'code-bracket', __('API and webhooks')]] : []),
    ] : [];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
        <meta name="broadcast-auth" content="{{ url('broadcasting/auth') }}" />
    </head>
    <body class="min-h-dvh lg:grid lg:grid-cols-[14rem_minmax(0,1fr)]" x-data="{ menu: false }" x-on:keydown.escape="menu = false">
        <a href="#main" class="sr-only z-50 rounded-[5px] bg-brand p-3 text-on-brand focus:not-sr-only focus:fixed focus:top-3 focus:left-3">{{ __('Skip to content') }}</a>

        <header class="flex items-center justify-between border-b border-line bg-subtle px-4 py-2 lg:hidden">
            <x-brand :href="route('dashboard')" wire:navigate />
            <button type="button" class="grid size-11 cursor-pointer place-content-center rounded-[5px] hover:bg-line" x-on:click="menu = ! menu" x-bind:aria-expanded="menu" aria-controls="menu" aria-label="{{ __('Menu') }}">
                <flux:icon name="bars-3" class="size-5" />
            </button>
        </header>

        <div id="menu" x-bind:class="menu ? 'flex' : 'max-lg:hidden'" class="flex-col border-line bg-subtle px-2.5 py-3 max-lg:border-b lg:sticky lg:top-0 lg:flex lg:h-dvh lg:border-e lg:py-4">
            <x-brand :href="route('dashboard')" class="mb-5 px-2 max-lg:hidden" wire:navigate />

            @if ($company)
                <p class="truncate px-2 pb-1.5 text-sm text-muted">{{ $company->name }}</p>
                <nav aria-label="{{ $company->name }}" class="grid gap-px">
                    @foreach ($links as [$route, $pattern, $icon, $label])
                        @php($active = request()->routeIs(...explode('|', $pattern)))
                        <a href="{{ route($route) }}" wire:navigate @if ($active) aria-current="page" @endif @class([
                            'flex min-h-8 items-center gap-2.5 rounded-[5px] px-2 max-lg:min-h-11',
                            'bg-line font-medium' => $active,
                            'text-muted hover:text-ink' => ! $active,
                        ])>
                            <flux:icon :name="$icon" variant="mini" class="size-4 shrink-0" />
                            {{ $label }}
                            @if ($route === 'tickets.index' && $waiting > 0)
                                <span class="ms-auto text-sm tabular-nums" aria-label="{{ trans_choice(':count open ticket|:count open tickets', $waiting) }}">{{ $waiting }}</span>
                            @endif
                        </a>
                    @endforeach
                </nav>
            @elseif (! request()->routeIs('dashboard', 'organizations.create'))
                <a href="{{ route('dashboard') }}" wire:navigate class="flex min-h-8 items-center gap-2.5 rounded-[5px] px-2 text-muted hover:text-ink max-lg:min-h-11">
                    <flux:icon name="arrow-left" variant="mini" class="size-4" />
                    {{ __('Back to your company') }}
                </a>
            @endif

            <div class="mt-auto pt-4">
                <x-ui.menu :label="__('Your account')" up class="w-full">
                    <x-slot:trigger>
                        <button type="button" class="flex min-h-10 w-full cursor-pointer items-center gap-2.5 rounded-[5px] px-2 text-start hover:bg-line" data-test="sidebar-menu-button">
                            <x-ui.avatar :name="$user->name" staff class="size-6! text-[0.625rem]!" />
                            <span class="min-w-0 flex-1 truncate">{{ $user->name }}</span>
                            <flux:icon name="chevron-up-down" variant="mini" class="size-4 shrink-0 text-muted" />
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

        <main id="main" class="min-w-0 px-4 py-6 sm:px-8 lg:py-7">
            <div class="mx-auto max-w-5xl">{{ $slot }}</div>
        </main>

        @persist('toast')
            <flux:toast.group><flux:toast /></flux:toast.group>
        @endpersist
        @fluxScripts
    </body>
</html>
