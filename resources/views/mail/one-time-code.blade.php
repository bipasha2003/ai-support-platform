<x-mail::message>
# {{ __('Your :sender code', ['sender' => $senderName]) }}

<x-mail::panel>
<p style="font-size: 28px; font-weight: 600; letter-spacing: 6px; text-align: center; margin: 0; color: #1c1f21;">{{ $code }}</p>
</x-mail::panel>

{{ __('Enter it on the page where you asked for it. It works once, for :minutes minutes.', ['minutes' => $minutes]) }}

{{ __('If you did not ask for a code, you can ignore this email. Never share the code with anyone.') }}
</x-mail::message>
