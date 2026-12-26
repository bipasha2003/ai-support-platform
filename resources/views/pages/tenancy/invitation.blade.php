<x-layouts::auth :title="__('Join :company', ['company' => $organization->name])">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Join :company', ['company' => $organization->name])"
            :description="__('This invitation is for :email.', ['email' => $invitation->email])"
        />

        @error('invitation')
            <flux:callout variant="danger" icon="exclamation-triangle" :heading="$message" />
        @enderror

        @auth
            <flux:text class="text-center">{{ __('You are signed in as :email.', ['email' => auth()->user()->email]) }}</flux:text>

            @if (strtolower(auth()->user()->email) === $invitation->email)
                <form method="POST" action="{{ route('invitations.accept', $token) }}">
                    @csrf
                    <flux:button type="submit" variant="primary" class="w-full">{{ __('Accept invitation') }}</flux:button>
                </form>
            @else
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <flux:button type="submit" class="w-full">{{ __('Log out to use the invited address') }}</flux:button>
                </form>
            @endif
        @else
            <flux:button :href="route('register')" variant="primary" class="w-full">{{ __('Create an account') }}</flux:button>
            <flux:button :href="route('login')" class="w-full">{{ __('I already have an account') }}</flux:button>
        @endauth
    </div>
</x-layouts::auth>
