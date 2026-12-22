@extends('layouts.donor')
@section('title', 'Dashboard')

@section('content')
<div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Welcome back, {{ auth()->user()->name }}</h1>
        <p class="mt-2 text-sm text-slate-500">See what you gave and how each slot was used.</p>
    </div>
    <a href="{{ route('donor.home') }}#organizations"
       class="w-fit rounded-lg bg-[#087f68] px-5 py-3 text-sm font-semibold text-white hover:bg-[#066b58]">Make a Donation</a>
</div>

<div class="mb-8 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ([
        ['Total donated', 'RM ' . number_format((float) $totalDonated, 2), $totalTransactions . ' successful ' . Str::plural('donation', $totalTransactions)],
        ['Slots donated', number_format((int) $totalSlots), 'RM10 per slot'],
        ['Slots used', number_format($slotsUsed), 'Selected for an approved fund'],
        ['Slots with proof', number_format($slotsWithProof), 'Photo uploaded by the organization'],
    ] as [$label, $value, $note])
        <div class="rounded-2xl border border-slate-200 bg-white p-6">
            <p class="text-sm text-slate-500">{{ $label }}</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $value }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $note }}</p>
        </div>
    @endforeach
</div>

<section class="mb-8 rounded-2xl border border-slate-200 bg-white p-6">
    <div class="mb-2 flex items-center justify-between">
        <h2 class="font-semibold text-slate-900">Recent Donations</h2>
        <a href="{{ route('donor.my-donations') }}" class="text-sm font-semibold text-teal-800 hover:underline">View all</a>
    </div>
    @forelse ($recentDonations as $donation)
        <a href="{{ route('donor.donation-details', $donation->transaction_id) }}"
           class="flex items-center justify-between gap-4 border-b border-slate-100 py-4 last:border-0 hover:bg-slate-50">
            <div class="min-w-0">
                <p class="break-words text-sm font-semibold">{{ $donation->tabung?->tabung_name ?? 'Tabung' }}</p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $donation->tabung?->organization?->organization_name ?? 'Organization' }} · {{ $donation->paid_at?->format('d M Y') }}
                </p>
            </div>
            <div class="shrink-0 text-right">
                <p class="text-sm font-bold">RM {{ number_format((float) $donation->total_amount, 2) }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $donation->slot_quantity }} {{ Str::plural('slot', $donation->slot_quantity) }}</p>
            </div>
        </a>
    @empty
        <p class="py-8 text-center text-sm text-slate-500">You have no completed donations yet.</p>
    @endforelse
</section>

<section>
    <h2 class="mb-4 font-semibold text-slate-900">Quick Access</h2>
    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        @foreach ([
            ['Explore Organizations', 'Choose an organization and one of its Tabungs.', route('donor.home') . '#organizations'],
            ['My Donations', 'Your full donation history and slot IDs.', route('donor.my-donations')],
            ['Donation Proof', 'Photos showing how your slots were used.', route('donor.view-proofs')],
        ] as [$label, $text, $url])
            <a href="{{ $url }}" class="rounded-2xl border border-slate-200 bg-white p-5 hover:border-teal-600">
                <p class="text-sm font-semibold text-slate-900">{{ $label }}</p>
                <p class="mt-2 text-sm text-slate-500">{{ $text }}</p>
            </a>
        @endforeach
    </div>
</section>
@endsection
