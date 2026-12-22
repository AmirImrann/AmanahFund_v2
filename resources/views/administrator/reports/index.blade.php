@extends('layouts.admin')

@section('content')
<style>@media print { aside, header, .no-print { display: none !important; } .lg\:pl-64 { padding-left: 0 !important; } main { padding: 0 !important; } }</style>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">{{ $title }} Report</h1>
    <p class="mt-2 text-sm text-slate-500">{{ $from->format('d M Y') }} to {{ $to->format('d M Y') }}</p>
</div>

<form method="GET" class="no-print mb-6 flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:flex-row lg:items-end">
    <label class="text-sm font-medium text-slate-700">Report type
        <select name="type" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@foreach ($types as $key => $label)<option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>@endforeach</select></label>
    <label class="text-sm font-medium text-slate-700">From <input type="date" name="from" value="{{ $from->toDateString() }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></label>
    <label class="text-sm font-medium text-slate-700">To <input type="date" name="to" value="{{ $to->toDateString() }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></label>
    <button class="rounded-lg bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-700">Generate</button>
    <a href="{{ route('admin.reports.export', ['type' => $type, 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-center text-sm font-semibold hover:bg-slate-50">Export CSV</a>
    <button type="button" onclick="window.print()" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold hover:bg-slate-50">Print</button>
</form>
@if ($errors->any())<p role="alert" class="mb-6 text-sm text-red-700">{{ $errors->first() }}</p>@endif

<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    @foreach ($summary as $label => $value)<div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">{{ $label }}</p><p class="mt-2 text-xl font-bold text-slate-900">{{ $value }}</p></div>@endforeach
</div>

<div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-slate-500"><tr>@foreach ($columns as $column)<th class="px-4 py-3 font-semibold {{ str_contains($column, '(RM)') ? 'text-right' : '' }}">{{ $column }}</th>@endforeach</tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($rows as $row)
                <tr>@foreach ($row as $index => $cell)<td class="px-4 py-3 {{ str_contains($columns[$index], '(RM)') ? 'text-right font-semibold' : '' }}">{{ $cell }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($columns) }}" class="px-4 py-10 text-center text-slate-500">No records in this period.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
