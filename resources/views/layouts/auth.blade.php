<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-dvh px-5">
        <div class="mx-auto max-w-sm py-10 sm:pt-20">
            <x-brand wire:navigate />
            <main class="mt-10">{{ $slot }}</main>
        </div>
        @persist('toast')
            <flux:toast.group><flux:toast /></flux:toast.group>
        @endpersist
        @fluxScripts
    </body>
</html>
