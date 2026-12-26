<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => __('Customer support from your own help articles')])
    </head>
    <body>
        <header class="mx-auto flex max-w-5xl items-center justify-between gap-4 px-5 py-4">
            <x-brand />
            <nav class="flex items-center gap-1.5" aria-label="{{ __('Account') }}">
                @auth
                    <x-ui.button :href="route('dashboard')">{{ __('Open tickets') }}</x-ui.button>
                @else
                    <x-ui.button variant="quiet" :href="route('login')">{{ __('Log in') }}</x-ui.button>
                    @if (Route::has('register'))
                        <x-ui.button :href="route('register')">{{ __('Sign up') }}</x-ui.button>
                    @endif
                @endauth
            </nav>
        </header>

        <main class="mx-auto max-w-5xl px-5 pt-12 pb-20 sm:pt-20">
            <h1 class="max-w-[22ch] text-[2rem] leading-[1.15] font-semibold tracking-[-0.02em] sm:text-[2.75rem]">{{ __('Answer customers from the help articles you already wrote') }}</h1>
            <p class="mt-5 max-w-[58ch] text-lg text-pretty leading-relaxed text-muted">{{ __('Questions arrive in one shared inbox. AI drafts a reply from your articles and shows which one it used. Someone on your team reads it, changes what they like, and sends it.') }}</p>
            <x-ui.button variant="primary" class="mt-7" :href="route(auth()->check() ? 'dashboard' : 'register')">{{ auth()->check() ? __('Open tickets') : __('Create a help desk') }}</x-ui.button>

            <img src="{{ asset('images/ticket.png') }}" width="1280" height="800" alt="{{ __('A customer asks about returning shoes. Below it is a suggested reply and the article it came from.') }}" class="mt-12 h-auto w-full rounded-[6px] border border-line sm:mt-16" />

            <div class="mt-14 grid gap-x-10 gap-y-8 border-t border-line pt-8 sm:grid-cols-3">
                @foreach ([
                    [__('It says when it does not know'), __('If no article covers the question, there is no draft. Your team answers, and that answer can become the next article.')],
                    [__('Customers need no password'), __('They enter their email, type in a 6-digit code, and see all their questions in one place.')],
                    [__('Nobody gets forgotten'), __('Set how soon a first reply should go out. Admins get an email when a ticket misses it.')],
                ] as [$title, $text])
                    <div>
                        <h2 class="font-semibold">{{ $title }}</h2>
                        <p class="mt-1 leading-relaxed text-pretty text-muted">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </main>
    </body>
</html>
