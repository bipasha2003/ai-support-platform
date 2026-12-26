<x-mail::message>
# {{ __('You have a reply from :company', ['company' => $companyName]) }}

{{ __('Ticket #:number: :subject', ['number' => $ticketNumber, 'subject' => $ticketSubject]) }}

<x-mail::button :url="$url">
{{ __('Read the reply') }}
</x-mail::button>
</x-mail::message>
