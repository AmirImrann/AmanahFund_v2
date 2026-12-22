@extends('layouts.admin')

@section('content')
@php($active = $suspension->isActive())
<a href="{{ route('admin.suspensions.index') }}" class="text-sm text-teal-700 hover:underline">← Back to Suspensions</a>
<div class="mb-6 mt-4 flex flex-wrap items-center gap-3">
    <h1 class="text-2xl font-bold text-slate-900">{{ $suspension->organization->organization_name }}</h1>
    <x-status-pill :tone="! $active ? 'slate' : ($suspension->isOverdue() ? 'red' : 'amber')">{{ ! $active ? $suspension->outcome : ($suspension->isOverdue() ? 'Decision overdue' : 'Active ban') }}</x-status-pill>
</div>
@if ($errors->any())<p role="alert" class="mb-6 text-sm text-red-700">{{ $errors->first() }}</p>@endif

<dl class="mb-6 grid grid-cols-2 gap-5 rounded-2xl border border-slate-200 bg-white p-6 text-sm shadow-sm lg:grid-cols-4">
    @foreach ([
        'From' => $suspension->starts_at->format('d M Y'),
        'Until' => $suspension->ends_at->format('d M Y'),
        'Suspended by' => $suspension->suspendedBy?->name ?? '-',
        'Offences' => $offences . ' of ' . config('amanahfund.max_offences'),
    ] as $label => $value)
        <div><dt class="text-slate-500">{{ $label }}</dt><dd class="mt-1 font-semibold">{{ $value }}</dd></div>
    @endforeach
    <div class="col-span-2 lg:col-span-4"><dt class="text-slate-500">Reason</dt><dd class="mt-1 break-words">{{ $suspension->reason }}</dd></div>
    @if (! $active)
        <div class="col-span-2 lg:col-span-4"><dt class="text-slate-500">Finished</dt><dd class="mt-1">{{ $suspension->resolved_at->format('d M Y, h:i A') }} by {{ $suspension->resolvedBy?->name ?? '-' }}</dd></div>
    @endif
</dl>

<div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
    <section>
        <h2 class="mb-3 font-semibold text-slate-900">Suspicious photo</h2>
        <x-proof-photo :proof="$suspension->proof" />
    </section>
    <section>
        <h2 class="mb-3 font-semibold text-slate-900">Appeal</h2>
        <div class="rounded-xl border border-slate-200 bg-white p-5 text-sm">
            @if ($suspension->appeal_status)
                <a href="{{ asset('storage/' . $suspension->appeal_photo) }}" target="_blank" rel="noopener"><img src="{{ asset('storage/' . $suspension->appeal_photo) }}" alt="New photo sent with the appeal" class="h-52 w-full rounded-lg bg-slate-100 object-cover"></a>
                <p class="mt-4 whitespace-pre-line break-words">{{ $suspension->appeal_message }}</p>
                <p class="mt-2 text-xs text-slate-500">Sent {{ $suspension->appealed_at->format('d M Y, h:i A') }}</p>
                @if ($suspension->appeal_response)
                    <p class="mt-4 rounded-lg bg-slate-50 p-3"><strong>{{ $suspension->appeal_status }}:</strong> {{ $suspension->appeal_response }}</p>
                @elseif ($active)
                    <form method="POST" action="{{ route('admin.suspensions.appeal', $suspension) }}" class="mt-5 space-y-3">
                        @csrf
                        <label for="response" class="font-medium text-slate-700">Your answer (the organization will read this)</label>
                        <textarea id="response" name="response" rows="3" required minlength="5" maxlength="2000" class="w-full rounded-lg border-slate-300 text-sm">{{ old('response') }}</textarea>
                        <div class="flex flex-wrap gap-3">
                            <button name="answer" value="Accepted" class="rounded-lg bg-teal-600 px-4 py-2.5 font-semibold text-white hover:bg-teal-700">Accept and lift ban</button>
                            <button name="answer" value="Rejected" class="rounded-lg border border-red-200 px-4 py-2.5 font-semibold text-red-700 hover:bg-red-50">Reject appeal</button>
                        </div>
                    </form>
                @endif
            @else
                <p class="text-slate-500">The organization has not sent an appeal.</p>
            @endif
        </div>
    </section>
</div>

@if ($active)
    <section class="grid grid-cols-1 gap-6 rounded-2xl border border-slate-200 bg-white p-6 text-sm shadow-sm lg:grid-cols-3">
        <form method="POST" action="{{ route('admin.suspensions.lift', $suspension) }}" class="space-y-3">
            @csrf
            <h2 class="font-semibold text-slate-900">Lift the ban</h2>
            <select name="photo_result" aria-label="Result for the photo" class="w-full rounded-lg border-slate-300 text-sm">
                <option value="Retake">Photo not accepted, needs a new one</option>
                <option value="Verified">Photo is genuine (not an offence)</option>
            </select>
            <button class="rounded-lg border border-slate-300 px-4 py-2.5 font-semibold hover:bg-slate-50">Lift ban</button>
        </form>
        <form method="POST" action="{{ route('admin.suspensions.extend', $suspension) }}" class="space-y-3">
            @csrf
            <h2 class="font-semibold text-slate-900">Extend the ban</h2>
            <select name="days" aria-label="Extra days" class="w-full rounded-lg border-slate-300 text-sm">@foreach (config('amanahfund.suspension_days') as $days)<option value="{{ $days }}">{{ $days }} more days</option>@endforeach</select>
            <button class="rounded-lg border border-slate-300 px-4 py-2.5 font-semibold hover:bg-slate-50">Extend</button>
        </form>
        <form method="POST" action="{{ route('admin.suspensions.deactivate', $suspension) }}" class="space-y-3"
              onsubmit="return confirm('Deactivate this organization permanently? It can no longer log in or appeal.');">
            @csrf
            <h2 class="font-semibold text-slate-900">Fraud confirmed</h2>
            <p class="text-slate-500">Blocks login and hides the organization from donors.</p>
            <button class="rounded-lg bg-red-600 px-4 py-2.5 font-semibold text-white hover:bg-red-700">Deactivate permanently</button>
        </form>
    </section>
@endif
@endsection
