@extends('layouts.public')
@section('title', $fundRequest->title)

@section('content')
<a href="{{ route('donor.organizations.show', $fundRequest->organization) }}" class="text-sm font-semibold text-teal-800 hover:underline">← {{ $fundRequest->organization->organization_name }}</a>

<x-suspended-notice :organization="$fundRequest->organization" />

<h1 class="mt-4 text-2xl font-bold text-slate-900">{{ $fundRequest->title }}</h1>
<p class="mt-3 max-w-prose whitespace-pre-line text-sm leading-6 text-slate-700">{{ $fundRequest->description }}</p>

<dl class="mt-6 grid grid-cols-2 gap-5 rounded-2xl border border-slate-200 bg-white p-6 text-sm lg:grid-cols-4">
    @foreach ([
        'Tabung' => $fundRequest->tabung?->tabung_name ?? '-',
        'Category' => $fundRequest->category?->name ?? '-',
        'Amount' => 'RM ' . number_format((float) ($fundRequest->allocation?->allocated_amount ?? $fundRequest->amount_approved), 2),
        'Released on' => $fundRequest->allocation?->allocated_at?->format('d M Y') ?? 'Not released yet',
    ] as $label => $value)
        <div><dt class="text-slate-500">{{ $label }}</dt><dd class="mt-1 font-semibold text-slate-900">{{ $value }}</dd></div>
    @endforeach
</dl>

<section class="mt-10">
    <h2 class="text-xl font-bold text-slate-900">Proof of use</h2>
    @if ($fundRequest->proofs->isNotEmpty())
        <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($fundRequest->proofs as $proof)
                <x-proof-photo :proof="$proof" reportable />
            @endforeach
        </div>
    @else
        <p class="mt-3 text-sm text-slate-500">The organization has not uploaded a proof photo yet.</p>
    @endif
</section>

<section class="mt-10" id="slots">
    <h2 class="text-xl font-bold text-slate-900">Donation slots used</h2>
    <p class="mt-1 text-sm text-slate-500">These RM10 slots were selected at random from paid slots in this Tabung. A slot can be used only once.</p>
    @if ($mySlotCount)
        <p class="mt-3 rounded-lg bg-teal-50 px-4 py-3 text-sm font-semibold text-teal-900">{{ $mySlotCount }} of these {{ $mySlotCount === 1 ? 'is' : 'are' }} yours.</p>
    @endif

    @if ($slots->isEmpty())
        <p class="mt-5 text-sm text-slate-500">Slots are selected when the admin releases this fund.</p>
    @else
        <div class="mt-5 overflow-x-auto rounded-2xl border border-slate-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500"><tr><th class="px-5 py-4 font-semibold">Slot ID</th><th class="px-5 py-4 font-semibold">Donor</th><th class="px-5 py-4 text-right font-semibold">Amount</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($slots as $item)
                        @php($transaction = $item->donationSlot->transaction)
                        <tr>
                            <td class="px-5 py-3 font-mono font-semibold">{{ $item->donationSlot->code }}</td>
                            <td class="px-5 py-3">{{ $transaction->publicDonorName() }}@if (auth()->id() === $transaction->user_id) <span class="font-semibold text-teal-800">(you)</span>@endif</td>
                            <td class="px-5 py-3 text-right">RM {{ number_format((float) $item->donationSlot->slot_amount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $slots->fragment('slots')->links() }}</div>
    @endif
</section>
@endsection
