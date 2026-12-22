@extends('layouts.donor')
@section('title', 'My Donations')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">My Donations</h1>
    <p class="mt-2 text-sm text-slate-500">
        RM {{ number_format((float) $totalDonated, 2) }} given through {{ number_format($totalSlots) }} {{ Str::plural('slot', (int) $totalSlots) }}
        in {{ number_format($totalTransactions) }} successful {{ Str::plural('donation', $totalTransactions) }}.
    </p>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
    @if ($donations->isEmpty())
        <div class="p-10 text-center text-sm text-slate-500">
            <p>You have not made a donation yet.</p>
            <a href="{{ route('donor.home') }}#organizations" class="mt-4 inline-block font-semibold text-teal-800 hover:underline">Explore Organizations</a>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500">
                    <tr>
                        @foreach (['Reference', 'Organization and Tabung', 'Date', 'Slots', 'Amount', 'Status', ''] as $heading)
                            <th class="whitespace-nowrap px-5 py-4 font-semibold">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($donations as $donation)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-4 font-medium">{{ $donation->transaction_reference }}</td>
                            <td class="min-w-48 px-5 py-4">
                                {{ $donation->tabung?->organization?->organization_name ?? 'Organization unavailable' }}
                                <span class="block text-xs text-slate-500">{{ $donation->tabung?->tabung_name }}</span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4">{{ ($donation->paid_at ?? $donation->created_at)->format('d M Y') }}</td>
                            <td class="px-5 py-4">{{ $donation->slot_quantity }}</td>
                            <td class="whitespace-nowrap px-5 py-4 font-semibold">RM {{ number_format((float) $donation->total_amount, 2) }}</td>
                            <td class="px-5 py-4">
                                <x-status-pill :tone="match ($donation->payment_status) { 'Successful', 'Success' => 'green', 'Pending' => 'amber', default => 'red' }">{{ $donation->payment_status }}</x-status-pill>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <a href="{{ route('donor.donation-details', $donation->transaction_id) }}" class="font-semibold text-teal-800 hover:underline">Track slots</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($donations->hasPages())
            <div class="border-t border-slate-200 p-5">{{ $donations->links() }}</div>
        @endif
    @endif
</div>
@endsection
