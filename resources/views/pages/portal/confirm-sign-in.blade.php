<x-layouts::portal :title="__('Sign in')">
    <section class="mx-auto max-w-sm space-y-6">
        <div>
            <flux:heading size="xl" level="1">{{ __('Sign in') }}</flux:heading>
            <flux:subheading>{{ __('Continue as :email', ['email' => $email]) }}</flux:subheading>
        </div>

        <form method="POST" action="{{ $action }}">
            @csrf
            <flux:button type="submit" variant="primary" class="w-full">{{ __('Continue') }}</flux:button>
        </form>
    </section>
</x-layouts::portal>
