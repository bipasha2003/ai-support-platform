@props(['message', 'mine' => false])

<article {{ $attributes->class([
    'rounded-xl border p-4',
    'border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900' => $mine,
    'border-zinc-200 dark:border-zinc-700' => ! $mine,
]) }}>
    <header class="mb-2 flex flex-wrap items-baseline justify-between gap-x-4">
        <flux:heading>
            {{ $message->author_name }}
            <span class="font-normal text-zinc-500 dark:text-zinc-400">{{ $message->isFromAgent() ? __('Support') : __('Customer') }}</span>
        </flux:heading>
        <time class="text-sm text-zinc-500 dark:text-zinc-400" datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->diffForHumans() }}</time>
    </header>
    <div class="whitespace-pre-wrap break-words text-sm">{{ $message->body }}</div>
</article>
