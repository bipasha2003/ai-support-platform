<x-layouts::auth :title="__('Forgot password')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Forgot password')" :description="__('We will email you a link to choose a new one.')" />

        <!-- Session Status -->
        <x-auth-session-status class="" :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-6">
            @csrf

            <!-- Email Address -->
            <x-ui.input
                name="email"
                :label="__('Email address')"
                type="email"
                required
                autofocus
                placeholder="email@example.com"
            />

            <x-ui.button variant="primary" type="submit" class="w-full" data-test="email-password-reset-link-button">
                {{ __('Send reset link') }}
            </x-ui.button>
        </form>

        <div class="space-x-1 rtl:space-x-reverse text-sm text-muted">
            <span>{{ __('Or, return to') }}</span>
            <x-ui.link :href="route('login')" wire:navigate>{{ __('log in') }}</x-ui.link>
        </div>
    </div>
</x-layouts::auth>
