{{-- Team email: a mentee asked to cash out referral commissions (revisi 2026-12-10). No account number here. --}}
<x-mail::message>
# {{ __('Ada permintaan pencairan referral') }}

{{ __(':name minta pencairan komisi referral sebesar :amount lewat :method.', [
    'name' => $payout->user->name,
    'amount' => 'Rp'.number_format($payout->amount, 0, ',', '.'),
    'method' => $payout->method,
]) }}

{{ __('Detail rekening ada di panel admin. Transfer manual, lalu tandai sudah ditransfer.') }}

<x-mail::button :url="url('/admin/referral-payouts')">
{{ __('Buka Pencairan referral') }}
</x-mail::button>

{{ __('Salam,') }}
Skular
</x-mail::message>
