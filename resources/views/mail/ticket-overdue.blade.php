<x-mail::message>
# {{ __('Ticket #:number is still waiting', ['number' => $ticketNumber]) }}

{{ __(':company has not sent a first reply to ":subject", and the deadline has passed.', ['company' => $companyName, 'subject' => $ticketSubject]) }}

<x-mail::button :url="$url">
{{ __('Open the ticket') }}
</x-mail::button>
</x-mail::message>
