@extends('layouts.admin')

@section('content')
<div class="mb-8">
    <h1 class="text-2xl font-bold text-slate-900">Donation Management</h1>
    <p class="mt-2 text-sm text-slate-500">Monitor donations and see how many of their slots have been used.</p>
</div>

<div class="mb-8 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
    @foreach (['Total donated' => 'RM ' . number_format((float) $totalDonated, 2), 'Operating cost to organizations' => 'RM ' . number_format((float) $operatingCostTotal, 2), 'Slots donated' => number_format($totalSlots), 'Donors' => number_format($donorCount)] as $label => $value)
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"><p class="text-sm text-slate-500">{{ $label }}</p><p class="mt-2 text-2xl font-bold text-slate-900">{{ $value }}</p></div>
    @endforeach
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <form method="GET" class="flex flex-col gap-3 border-b border-slate-200 p-5 sm:flex-row">
        <input type="search" name="search" value="{{ $search }}" aria-label="Search donations" placeholder="Reference, donor, Tabung or organization" class="w-full rounded-lg border-slate-300 text-sm sm:max-w-sm">
        <select name="status" aria-label="Payment status" class="rounded-lg border-slate-300 text-sm">
            <option value="">All statuses</option>
            @foreach ($statuses as $option)<option @selected($status === $option)>{{ $option }}</option>@endforeach
        </select>
        <button class="rounded-lg bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-700">Search</button>
    </form>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-500"><tr>@foreach (['Reference', 'Donor', 'Organization and Tabung', 'Date', 'Amount', 'Slots used', 'Status'] as $heading)<th class="whitespace-nowrap px-5 py-4 font-semibold">{{ $heading }}</th>@endforeach</tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($donations as $donation)
                    <tr>
                        <td class="whitespace-nowrap px-5 py-4 font-medium">{{ $donation->transaction_reference }}</td>
                        <td class="px-5 py-4">{{ $donation->donor?->name ?? '-' }}@if ($donation->is_anonymous)<span class="block text-xs text-slate-500">Anonymous to the public</span>@endif</td>
                        <td class="min-w-48 px-5 py-4">{{ $donation->tabung?->organization?->organization_name }}<span class="block text-xs text-slate-500">{{ $donation->tabung?->tabung_name }}</span></td>
                        <td class="whitespace-nowrap px-5 py-4">{{ ($donation->paid_at ?? $donation->created_at)->format('d M Y') }}</td>
                        <td class="whitespace-nowrap px-5 py-4 font-semibold">RM {{ number_format((float) $donation->total_amount, 2) }}
                            @if ((float) $donation->operating_cost_amount > 0)<span class="block text-xs font-normal text-slate-500">+ RM {{ number_format((float) $donation->operating_cost_amount, 2) }} operating cost</span>@endif
                            @if ((float) $donation->support_amount > 0)<span class="block text-xs font-normal text-slate-500">+ RM {{ number_format((float) $donation->support_amount, 2) }} tip</span>@endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">{{ $donation->paid_at ? $donation->used_slots_count . ' of ' . $donation->slot_quantity : '-' }}</td>
                        <td class="px-5 py-4"><x-status-pill :tone="$donation->paid_at ? 'green' : ($donation->payment_status === 'Pending' ? 'amber' : 'red')">{{ $donation->payment_status }}</x-status-pill></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">No donations match this search.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($donations->hasPages())<div class="border-t border-slate-200 p-5">{{ $donations->links() }}</div>@endif
</div>
@endsection
