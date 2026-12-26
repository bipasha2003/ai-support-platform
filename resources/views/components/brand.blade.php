@props(['href' => null])

<a href="{{ $href ?? route('home') }}" {{ $attributes->class('inline-flex items-center gap-2 text-lg leading-none font-semibold') }}>
    <svg viewBox="0 0 20 20" class="size-5 shrink-0 text-brand" aria-hidden="true">
        <path fill="currentColor" d="M3 2h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-6.2L6 19v-4H3a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2Z" />
        <path fill="none" stroke="var(--surface)" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="m6.5 8.7 2.4 2.4 4.6-5" />
    </svg>
    <span>{{ config('app.name') }}</span>
</a>
