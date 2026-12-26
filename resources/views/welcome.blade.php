<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => __('Customer support with checked AI replies')])
    </head>
    <body>
        <div class="bg-counter text-white">
            <header class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-6 py-5">
                <x-brand />
                <nav class="flex items-center gap-2" aria-label="{{ __('Account') }}">
                    @auth
                        <x-ui.button variant="stub" :href="route('dashboard')">{{ __('Open your tickets') }}</x-ui.button>
                    @else
                        <a href="{{ route('login') }}" class="flex min-h-11 items-center rounded-md px-4 font-medium hover:bg-white/10">{{ __('Log in') }}</a>
                        @if (Route::has('register'))
                            <x-ui.button variant="stub" :href="route('register')">{{ __('Create an account') }}</x-ui.button>
                        @endif
                    @endauth
                </nav>
            </header>

            <div class="mx-auto grid max-w-6xl gap-x-16 gap-y-12 px-6 pt-12 pb-20 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)] lg:pt-20 lg:pb-28">
                <div>
                    <h1 class="font-sign text-6xl leading-[0.98] font-semibold text-balance sm:text-7xl">{{ __('No customer loses their place in line') }}</h1>
                    <p class="mt-6 max-w-md text-xl text-pretty text-white/85">{{ __('Every question gets a number and a reply drafted from your own help articles. Your team checks it before it goes out.') }}</p>
                    <div class="mt-8">
                        <x-ui.button variant="stub" :href="route(auth()->check() ? 'dashboard' : 'register')" class="min-h-12! px-6!">{{ auth()->check() ? __('Open your tickets') : __('Set up your help desk') }}</x-ui.button>
                    </div>
                </div>

                <figure class="text-ink [--ticket-behind:var(--color-counter)]" aria-label="{{ __('Example of a ticket being answered') }}">
                    <x-ticket.card number="47" :subject="__('Shoes do not fit')" waiting>
                        {{ __('Rahul Verma, 2 minutes ago') }}
                    </x-ticket.card>
                    <div class="mt-3 space-y-3 rounded-md bg-paper p-4">
                        <x-ticket.message author="Rahul Verma">{{ __('My running shoes are too small. Can I still return them after 10 days?') }}</x-ticket.message>
                        <x-ui.panel class="space-y-3 border-2 border-dashed border-brand!">
                            <p class="font-sign text-2xl leading-tight font-semibold">{{ __('Suggested reply') }}</p>
                            <p>{{ __('Yes, you can return them within 15 days of delivery, as long as they are unworn. The return is free.') }}</p>
                            <p class="flex items-center gap-2 text-sm font-medium text-muted"><flux:icon name="book-open" variant="mini" class="size-4" /> {{ __('Based on "Returns and refunds"') }}</p>
                        </x-ui.panel>
                    </div>
                </figure>
            </div>
        </div>

        <main class="mx-auto max-w-6xl px-6 py-20">
            <h2 class="max-w-xl font-sign text-4xl leading-tight font-semibold text-balance">{{ __('What happens to a question') }}</h2>
            <ol class="mt-10 grid gap-4 md:grid-cols-3">
                @foreach ([
                    [__('It gets a number'), __('The customer writes on your help page. No password, just a code sent to their email.')],
                    [__('AI looks it up'), __('It reads your help articles and drafts a reply. If they do not cover the question, it says so instead of guessing.')],
                    [__('A person sends it'), __('Your agent edits or approves the draft. The customer sees the reply right away.')],
                ] as $index => [$title, $text])
                    <li class="ticket">
                        <div class="ticket-stub text-4xl!" @if ($index === 0) data-waiting @endif>{{ $index + 1 }}</div>
                        <div class="p-5 ps-6">
                            <h3 class="text-lg font-semibold">{{ $title }}</h3>
                            <p class="mt-1 text-muted">{{ $text }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </main>
        @fluxScripts
    </body>
</html>
