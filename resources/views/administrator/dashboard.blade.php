@extends('layouts.admin')

@section('content')
<div class="mb-8">
    <h1 class="text-2xl font-bold text-slate-900">Admin Dashboard</h1>
    <p class="mt-2 text-sm text-slate-500">Money received, money released, and what needs your action.</p>
</div>

<div class="mb-8 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ([
        ['Total donated', 'RM ' . number_format((float) $totalDonated, 2), route('admin.donations.index')],
        ['Total allocated', 'RM ' . number_format((float) $totalAllocated, 2), route('admin.reports.index', ['type' => 'allocations'])],
        ['Organizations', number_format($organizationCount), route('admin.organizations.index')],
        ['Tabungs', number_format($tabungCount), route('admin.tabungs.index')],
    ] as [$label, $value, $url])
        <a href="{{ $url }}" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm hover:border-teal-600"><p class="text-sm text-slate-500">{{ $label }}</p><p class="mt-2 text-2xl font-bold text-slate-900">{{ $value }}</p></a>
    @endforeach
</div>

<div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="mb-3 font-semibold text-slate-900">Needs action</h2>
        @foreach ([
            ['Organization applications to review', $pendingApplications, route('admin.organization-applications.index')],
            ['Fund requests to review', $pendingRequests, route('admin.fund-requests.index', ['status' => 'Pending'])],
            ['Approved funds to allocate', $awaitingAllocation, route('admin.fund-requests.index', ['status' => 'Approved'])],
            ['Proof photos to review', $proofsToReview, route('admin.proofs.index')],
            ['Appeals to answer', $openAppeals, route('admin.suspensions.index')],
            ['Bans past their end date', $endedBans, route('admin.suspensions.index')],
            ['Allocated funds with no proof yet', $awaitingProof, route('admin.fund-requests.index', ['status' => 'Approved'])],
        ] as [$label, $count, $url])
            <a href="{{ $url }}" class="flex items-center justify-between border-b border-slate-100 py-4 text-sm last:border-0 hover:bg-slate-50">{{ $label }}<x-status-pill :tone="$count ? 'amber' : 'slate'">{{ $count }}</x-status-pill></a>
        @endforeach
    </section>
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="mb-3 font-semibold text-slate-900">Recent donations</h2>
        @forelse ($recentDonations as $donation)
            <div class="flex justify-between gap-4 border-b border-slate-100 py-3 text-sm last:border-0">
                <span>{{ $donation->donor?->name }}<span class="block text-xs text-slate-500">{{ $donation->tabung?->organization?->organization_name }} · {{ $donation->tabung?->tabung_name }}</span></span>
                <strong class="shrink-0">RM {{ number_format((float) $donation->total_amount, 2) }}</strong>
            </div>
        @empty
            <p class="py-6 text-sm text-slate-500">No donations yet.</p>
        @endforelse
    </section>
</div>
@endsection
