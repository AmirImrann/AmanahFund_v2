@extends('layouts.donor')
@section('title', 'Payment Confirmation')

{{-- Check again until Stripe confirms the payment. --}}
@if ($transaction?->payment_status === 'Pending')
    @push('head')<meta http-equiv="refresh" content="5">@endpush
@endif

@section('content')
<div class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-8 text-center">
    @if ($transaction?->paid_at)
        <h1 class="text-2xl font-bold text-slate-900">Donation confirmed</h1>
        <p class="mt-3 text-slate-600">
            RM {{ number_format((float) $transaction->total_amount, 2) }} was added to {{ $transaction->tabung?->tabung_name }}.
            Your slot IDs are ready.
        </p>
        <a href="{{ route('donor.donation-details', $transaction->transaction_id) }}" class="mt-6 inline-block rounded-lg bg-[#087f68] px-5 py-3 text-sm font-semibold text-white hover:bg-[#066b58]">View my slots</a>
    @else
        <h1 class="text-2xl font-bold text-slate-900">Confirming your payment</h1>
        <p class="mt-3 text-slate-600">We are waiting for Stripe to confirm it. This page checks again by itself.</p>
        <a href="{{ route('donor.my-donations') }}" class="mt-6 inline-block text-sm font-semibold text-teal-800 hover:underline">Go to My Donations</a>
    @endif
</div>
@endsection
