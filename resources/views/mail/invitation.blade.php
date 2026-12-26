<x-mail::message>
# {{ __('Join :company', ['company' => $companyName]) }}

{{ __(':name invited you to join the :company support team.', ['name' => $inviterName, 'company' => $companyName]) }}

<x-mail::button :url="$url">
{{ __('View invitation') }}
</x-mail::button>

{{ __('The link works for :days days. If you were not expecting this, you can ignore it.', ['days' => \App\Modules\Tenancy\Actions\InviteMember::DAYS_VALID]) }}
</x-mail::message>
