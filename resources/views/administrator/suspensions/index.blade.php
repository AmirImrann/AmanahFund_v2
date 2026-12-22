@extends('layouts.admin')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Suspensions</h1>
    <p class="mt-2 text-sm text-slate-500">A ban stays active until you decide, even after its end date.</p>
</div>

<div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-slate-500"><tr>@foreach (['Organization', 'Reason', 'From', 'Until', 'Appeal', 'Status', ''] as $heading)<th class="whitespace-nowrap px-5 py-4 font-semibold">{{ $heading }}</th>@endforeach</tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($suspensions as $suspension)
                <tr>
                    <td class="px-5 py-4 font-semibold">{{ $suspension->organization?->organization_name }}</td>
                    <td class="min-w-48 px-5 py-4">{{ Str::limit($suspension->reason, 70) }}</td>
                    <td class="whitespace-nowrap px-5 py-4">{{ $suspension->starts_at->format('d M Y') }}</td>
                    <td class="whitespace-nowrap px-5 py-4">{{ $suspension->ends_at->format('d M Y') }}</td>
                    <td class="whitespace-nowrap px-5 py-4">{{ $suspension->appeal_status === 'Pending' ? 'Needs an answer' : ($suspension->appeal_status ?? 'None') }}</td>
                    <td class="px-5 py-4">
                        <x-status-pill :tone="! $suspension->isActive() ? 'slate' : ($suspension->isOverdue() ? 'red' : 'amber')">
                            {{ ! $suspension->isActive() ? $suspension->outcome : ($suspension->isOverdue() ? 'Decision overdue' : 'Active') }}
                        </x-status-pill>
                    </td>
                    <td class="px-5 py-4"><a href="{{ route('admin.suspensions.show', $suspension) }}" class="font-semibold text-teal-700 hover:underline">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">No organization has been suspended.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-6">{{ $suspensions->links() }}</div>
@endsection
