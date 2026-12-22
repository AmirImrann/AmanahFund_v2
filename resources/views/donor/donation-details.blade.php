@extends('layouts.donor')
@section('title', 'Donation Details')

@section('content')
@php($paid = $donation->paid_at !== null)
<a href="{{ route('donor.my-donations') }}" class="text-sm font-semibold text-teal-800 hover:underline">← Back to My Donations</a>

<div class="mb-6 mt-4 flex flex-wrap items-center gap-3">
    <h1 class="text-2xl font-bold text-slate-900">{{ $donation->transaction_reference }}</h1>
    <x-status-pill :tone="$paid ? 'green' : ($donation->payment_status === 'Pending' ? 'amber' : 'red')">{{ $donation->payment_status }}</x-status-pill>
</div>

<dl class="mb-6 grid grid-cols-1 gap-5 rounded-2xl border border-slate-200 bg-white p-6 text-sm sm:grid-cols-2 lg:grid-cols-4">
    @foreach ([
        'Organization' => $donation->tabung?->organization?->organization_name ?? 'Unavailable',
        'Tabung' => $donation->tabung?->tabung_name ?? 'Unavailable',
        'Amount' => 'RM ' . number_format((float) $donation->total_amount, 2) . ' (' . $donation->slot_quantity . ' ' . Str::plural('slot', $donation->slot_quantity) . ')',
        'Paid on' => $donation->paid_at?->format('d M Y, h:i A') ?? 'Not completed',
    ] as $label => $value)
        <div><dt class="text-slate-500">{{ $label }}</dt><dd class="mt-1 break-words font-semibold text-slate-900">{{ $value }}</dd></div>
    @endforeach
</dl>

@if ($donation->payableCents() !== $donation->cents('total_amount'))
    <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 text-sm">
        <h2 class="font-semibold text-slate-900">Payment Summary</h2>
        <dl class="mt-4 max-w-md space-y-2">
            @foreach (array_filter([
                'Donation to the Tabung' => $donation->cents('total_amount'),
                'Operating cost (' . (float) $donation->operating_cost_rate . '%) to the organization' => $donation->cents('operating_cost_amount'),
                'Support AmanahFund' => $donation->cents('support_amount'),
            ]) as $label => $cents)
                <div class="flex justify-between gap-4"><dt class="text-slate-500">{{ $label }}</dt><dd>RM {{ number_format($cents / 100, 2) }}</dd></div>
            @endforeach
            <div class="flex justify-between gap-4 border-t border-slate-200 pt-2 font-semibold"><dt>{{ $paid ? 'Total paid' : 'Total' }}</dt><dd>RM {{ number_format($donation->payableCents() / 100, 2) }}</dd></div>
        </dl>
    </section>
@endif

@if ($paid)
    <form method="POST" action="{{ route('donor.donations.visibility', $donation->transaction_id) }}"
          class="mb-6 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-6 sm:flex-row sm:items-center sm:justify-between">
        @csrf
        @method('PATCH')
        <input type="hidden" name="show_name" value="{{ $donation->is_anonymous ? 1 : 0 }}">
        <p class="text-sm">Other people see these slots as <strong>{{ $donation->publicDonorName() }}</strong>.</p>
        <button class="w-fit rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold hover:bg-slate-50">
            {{ $donation->is_anonymous ? 'Show my name' : 'Make anonymous' }}
        </button>
    </form>
@endif

<section class="rounded-2xl border border-slate-200 bg-white p-6">
    <h2 class="font-semibold text-slate-900">Your Slots</h2>
    <p class="mt-2 text-sm text-slate-500">When a fund is released from this Tabung, the system randomly selects paid slots to cover it. Each slot is used once.</p>

    @if (! $paid)
        <p class="mt-6 text-sm text-slate-600">Slot IDs are created after the payment is confirmed.</p>
    @else
        <div class="mt-4 divide-y divide-slate-100">
            @foreach ($donation->slots as $slot)
                @php($fund = $slot->slotAllocation?->fundAllocation?->fundRequest)
                <div class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="font-mono text-sm font-semibold">{{ $slot->code }}</p>
                        <p class="mt-1 text-sm text-slate-500">
                            @if ($fund)
                                Used for <a href="{{ route('funds.show', $fund) }}" class="font-semibold text-teal-800 hover:underline">{{ $fund->title }}</a>
                            @else
                                Not selected for a fund yet
                            @endif
                        </p>
                    </div>
                    <x-status-pill :tone="! $fund ? 'slate' : ($fund->proofs_count ? 'green' : 'amber')">
                        {{ ! $fund ? 'Waiting' : ($fund->proofs_count ? 'Proof available' : 'Waiting for proof') }}
                    </x-status-pill>
                </div>
            @endforeach
        </div>
    @endif
</section>
@endsection
