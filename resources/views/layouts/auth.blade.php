<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="grid min-h-dvh grid-rows-[auto_1fr]">
        <header class="bg-counter px-6 py-4 text-white">
            <div class="mx-auto max-w-md"><x-brand wire:navigate /></div>
        </header>
        <main class="px-6 py-10 sm:py-16">
            <div class="mx-auto max-w-md">{{ $slot }}</div>
        </main>
        @persist('toast')
            <flux:toast.group><flux:toast /></flux:toast.group>
        @endpersist
        @fluxScripts
    </body>
</html>
