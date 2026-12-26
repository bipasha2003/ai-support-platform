<x-layouts::auth :title="__('Join :company', ['company' => $organization->name])">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Join :company', ['company' => $organization->name])"
            :description="__('This invitation is for :email.', ['email' => $invitation->email])"
        />

        @error('invitation')
            <x-ui.notice tone="bad">{{ $message }}</x-ui.notice>
        @enderror

        @auth
            <x-ui.text>{{ __('You are signed in as :email.', ['email' => auth()->user()->email]) }}</x-ui.text>

            @if (strtolower(auth()->user()->email) === $invitation->email)
                <form method="POST" action="{{ route('invitations.accept', $token) }}">
                    @csrf
                    <x-ui.button type="submit" variant="primary" class="w-full">{{ __('Accept invitation') }}</x-ui.button>
                </form>
            @else
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-ui.button type="submit" class="w-full">{{ __('Log out to use the invited address') }}</x-ui.button>
                </form>
            @endif
        @else
            <x-ui.button :href="route('register')" variant="primary" class="w-full">{{ __('Create an account') }}</x-ui.button>
            <x-ui.button :href="route('login')" class="w-full">{{ __('I already have an account') }}</x-ui.button>
        @endauth
    </div>
</x-layouts::auth>
