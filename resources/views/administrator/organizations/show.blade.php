
@extends('layouts.admin')

@section('content')

<div class="mb-8">
    <a href="{{ route('admin.organizations.index') }}"
       class="text-sm text-teal-700 hover:underline">
        ← Back to Organizations
    </a>

    <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">
                {{ $organization->organization_name }}
            </h1>

            <p class="text-sm text-slate-500 mt-2">
                Organization profile and tabung information.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('admin.organizations.edit', $organization) }}"
               class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 transition">
                Edit Organization
            </a>

            @if ($organization->isSuspended() && $organization->activeSuspension)
                <a href="{{ route('admin.suspensions.show', $organization->activeSuspension) }}"
                   class="rounded-lg bg-amber-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-amber-700">
                    Manage ban
                </a>
            @else
            <form action="{{ route('admin.organizations.status', $organization) }}"
                  method="POST"
                  onsubmit="return confirm('Are you sure you want to change this organization status?');">
                @csrf
                @method('PATCH')

                <button type="submit"
                        class="rounded-lg px-5 py-2.5 text-sm font-semibold text-white transition
                        {{ $organization->status === 'Active'
                            ? 'bg-red-600 hover:bg-red-700'
                            : 'bg-green-600 hover:bg-green-700' }}">
                    {{ $organization->status === 'Active' ? 'Deactivate' : 'Activate' }}
                </button>
            </form>
            @endif
        </div>
    </div>
</div>



<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    {{-- Organization Information --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <h2 class="text-lg font-semibold mb-5 text-slate-900">
            Organization Information
        </h2>

        <div class="space-y-4 text-sm">

            <div>
                <p class="text-slate-500">Organization Name</p>
                <p class="font-semibold text-slate-800">
                    {{ $organization->organization_name }}
                </p>
            </div>

            <div>
                <p class="text-slate-500">Registration Number</p>
                <p class="font-semibold text-slate-800">
                    {{ $organization->registration_no ?? 'Not provided' }}
                </p>
            </div>

            <div>
                <p class="text-slate-500">Organization Type</p>
                <p class="font-semibold text-slate-800">
                    {{ $organization->organization_type ?? 'Not provided' }}
                </p>
            </div>

            <div>
                <p class="text-slate-500">Email Address</p>
                <p class="font-semibold text-slate-800">
                    {{ $organization->user->email ?? 'Not provided' }}
                </p>
            </div>

            <div>
                <p class="text-slate-500">Contact Number</p>
                <p class="font-semibold text-slate-800">
                    {{ $organization->contact_no ?? 'Not provided' }}
                </p>
            </div>

            <div>
                <p class="text-slate-500">Address</p>
                <p class="font-semibold text-slate-800">
                    {{ $organization->address ?? 'Not provided' }}
                </p>
            </div>

            <div>
                <p class="text-slate-500">Description</p>
                <p class="text-slate-800">
                    {{ $organization->description ?? 'Not provided' }}
                </p>
            </div>

            <div>
                <p class="text-slate-500">Account Status</p>

                <span class="inline-flex mt-1 rounded-full px-3 py-1 text-xs font-semibold
                    {{ $organization->status === 'Active'
                        ? 'bg-green-100 text-green-700'
                        : 'bg-red-100 text-red-700' }}">
                    {{ $organization->status }}
                </span>
            </div>

        </div>
    </div>

    {{-- Organization Tabungs --}}
    <div class="h-fit bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-slate-900">
            Tabungs ({{ $organization->tabungs->count() }})
        </h2>

        <p class="mt-1 mb-5 text-sm text-slate-500">
            RM {{ number_format((float) $organization->tabungs->sum('available_balance'), 2) }} available in total,
            from RM {{ number_format((float) $organization->tabungs->sum('total_donation'), 2) }} donated.
        </p>

        <div class="divide-y divide-slate-100">
            @forelse ($organization->tabungs as $tabung)
                <a href="{{ route('admin.tabungs.show', $tabung) }}" class="block py-4 hover:bg-slate-50">
                    <div class="flex items-center justify-between gap-3">
                        <p class="font-semibold text-slate-800">{{ $tabung->tabung_name }}</p>
                        <x-status-pill :tone="$tabung->status === 'Active' ? 'green' : 'slate'">{{ $tabung->status }}</x-status-pill>
                    </div>
                    <dl class="mt-3 grid grid-cols-3 gap-3 text-sm">
                        <div><dt class="text-slate-500">Donated</dt><dd class="font-semibold">RM {{ number_format((float) $tabung->total_donation, 2) }}</dd></div>
                        <div><dt class="text-slate-500">Allocated</dt><dd class="font-semibold">RM {{ number_format((float) $tabung->total_allocated, 2) }}</dd></div>
                        <div><dt class="text-slate-500">Available</dt><dd class="font-semibold text-teal-700">RM {{ number_format((float) $tabung->available_balance, 2) }}</dd></div>
                    </dl>
                    <p class="mt-2 text-xs text-slate-500">
                        {{ $tabung->target_amount ? 'Target RM ' . number_format((float) $tabung->target_amount, 2) . ' · ' : '' }}{{ $tabung->fund_requests_count }} fund {{ Str::plural('request', $tabung->fund_requests_count) }}
                        · Operating cost {{ $tabung->operatingCostLabel() }} (RM {{ number_format((float) $tabung->operating_cost_collected, 2) }} collected)
                    </p>
                </a>
            @empty
                <p class="text-sm text-slate-500">This organization has no Tabung yet. It can create one in the mobile app.</p>
            @endforelse
        </div>
    </div>

</div>

@endsection
