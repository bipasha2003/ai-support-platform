<div class="space-y-8">
    <x-ui.page-header :title="__('Your settings')" />

    <nav aria-label="{{ __('Settings') }}" class="flex gap-1 overflow-x-auto border-b border-line">
        @foreach (['profile.edit' => __('Profile'), 'security.edit' => __('Security'), 'appearance.edit' => __('Appearance')] as $route => $label)
            @php($active = request()->routeIs($route))
            <a href="{{ route($route) }}" wire:navigate @if ($active) aria-current="page" @endif @class(['-mb-px flex min-h-11 items-center border-b-3 px-3 font-medium', 'border-brand text-brand' => $active, 'border-transparent text-muted hover:text-ink' => ! $active])>{{ $label }}</a>
        @endforeach
    </nav>

    <div class="max-w-lg">
        <x-ui.heading size="lg">{{ $heading ?? '' }}</x-ui.heading>
        <x-ui.text>{{ $subheading ?? '' }}</x-ui.text>
        <div class="mt-5">{{ $slot }}</div>
    </div>
</div>
