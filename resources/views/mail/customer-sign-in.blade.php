<x-mail::message>
# {{ __(':company support', ['company' => $companyName]) }}

{{ __('Use this button to see your tickets or ask a new question.') }}

<x-mail::button :url="$url">
{{ __('Sign in') }}
</x-mail::button>

{{ __('The link works once, for :minutes minutes. If you did not ask for it, you can ignore this email.', ['minutes' => \App\Modules\Tickets\Mail\SignInMail::MINUTES_VALID]) }}
</x-mail::message>
