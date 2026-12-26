@props(['href' => null])

<a href="{{ $href ?? route('home') }}" {{ $attributes->class('inline-flex items-center gap-2.5 font-sign text-2xl leading-none font-semibold') }}>
    <svg viewBox="0 0 32 24" class="h-6 w-8 shrink-0" aria-hidden="true">
        <path fill="#ffd23f" d="M3 0h26a3 3 0 0 1 3 3v5a4 4 0 0 0 0 8v5a3 3 0 0 1-3 3H3a3 3 0 0 1-3-3v-5a4 4 0 0 0 0-8V3a3 3 0 0 1 3-3Z" />
        <path fill="none" stroke="#14234a" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="m10.5 12.5 4 4 7.5-9" />
    </svg>
    <span>{{ config('app.name') }}</span>
</a>
