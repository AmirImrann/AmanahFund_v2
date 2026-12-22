@extends('layouts.admin')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Proof Review</h1>
    <p class="mt-2 text-sm text-slate-500">Check each photo. Reported photos are shown first.</p>
</div>

<nav aria-label="Filter proof photos" class="mb-6 flex flex-wrap gap-2">
    @foreach ($filters as $value => $label)
        <a href="{{ route('admin.proofs.index', array_filter(['status' => $value])) }}" @if ($status === $value) aria-current="page" @endif
           class="rounded-lg px-4 py-2 text-sm font-semibold {{ $status === $value ? 'bg-teal-600 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">{{ $label }}</a>
    @endforeach
</nav>

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
    @forelse ($proofs as $proof)
        @php([$reviewText, $reviewTone] = $proof->reviewLabel())
        <a href="{{ route('admin.proofs.show', $proof) }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm hover:border-teal-600">
            <img src="{{ $proof->imageUrl() }}" alt="Proof photo: {{ $proof->description }}" class="h-44 w-full bg-slate-100 object-cover" loading="lazy">
            <div class="space-y-2 p-4 text-sm">
                <p class="font-semibold text-slate-900">{{ $proof->fundRequest?->title }}</p>
                <p class="text-slate-500">{{ $proof->fundRequest?->organization?->organization_name }} · {{ $proof->uploaded_at?->format('d M Y') }}</p>
                <div class="flex flex-wrap gap-2">
                    <x-status-pill :tone="$reviewTone">{{ $reviewText }}</x-status-pill>
                    @if ($proof->open_reports_count)
                        <x-status-pill tone="red">{{ $proof->open_reports_count }} {{ Str::plural('report', $proof->open_reports_count) }}</x-status-pill>
                    @endif
                </div>
            </div>
        </a>
    @empty
        <p class="rounded-2xl border border-slate-200 bg-white p-8 text-sm text-slate-500 sm:col-span-2 xl:col-span-3">No photos here.</p>
    @endforelse
</div>
<div class="mt-6">{{ $proofs->links() }}</div>
@endsection
