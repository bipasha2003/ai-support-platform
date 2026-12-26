<x-mail::message>
# {{ __('Your :sender code', ['sender' => $senderName]) }}

<x-mail::panel>
<p style="font-size: 32px; font-weight: 700; letter-spacing: 8px; text-align: center; margin: 0; color: #14234a;">{{ $code }}</p>
</x-mail::panel>

{{ __('Enter it on the page where you asked for it. It works once, for :minutes minutes.', ['minutes' => $minutes]) }}

{{ __('If you did not ask for a code, you can ignore this email. Never share the code with anyone.') }}
</x-mail::message>
