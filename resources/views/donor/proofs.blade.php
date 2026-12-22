@extends('layouts.donor')
@section('title', 'Donation Proof')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Donation Proof</h1>
    <p class="mt-2 text-sm text-slate-500">Each fund that used your slots, and the photos the organization took as proof.</p>
</div>

@if ($waitingSlots)
    <p class="mb-6 rounded-xl border border-slate-200 bg-white px-5 py-4 text-sm text-slate-600">
        {{ number_format($waitingSlots) }} of your paid {{ Str::plural('slot', $waitingSlots) }} {{ $waitingSlots === 1 ? 'has' : 'have' }} not been selected for a fund yet.
    </p>
@endif

@forelse ($funds as $fund)
    @php($mine = $fund->allocation->slotAllocations)
    <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">{{ $fund->title }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $fund->organization?->organization_name }} · {{ $fund->tabung?->tabung_name }}</p>
            </div>
            <a href="{{ route('funds.show', $fund) }}" class="shrink-0 text-sm font-semibold text-teal-800 hover:underline">Fund details</a>
        </div>

        <p class="mt-5 text-sm font-semibold">Your slots in this fund: {{ $mine->count() }} (RM {{ number_format($mine->count() * 10, 2) }})</p>
        <div class="mt-2 flex flex-wrap gap-2">
            @foreach ($mine->take(12) as $item)
                <span class="rounded-md bg-slate-100 px-2 py-1 font-mono text-xs">{{ $item->donationSlot->code }}</span>
            @endforeach
            @if ($mine->count() > 12)
                <span class="px-1 py-1 text-xs text-slate-500">and {{ $mine->count() - 12 }} more</span>
            @endif
        </div>

        <ol class="mt-5 grid grid-cols-1 gap-3 text-sm sm:grid-cols-3">
            @foreach ([
                ['Paid', $mine->min(fn ($item) => $item->donationSlot->transaction->paid_at)],
                ['Randomly selected', $fund->allocation->allocated_at],
                ['Proof uploaded', $fund->proofs->first()?->uploaded_at],
            ] as [$step, $when])
                <li class="border-t-4 pt-3 {{ $when ? 'border-[#087f68]' : 'border-slate-200 text-slate-500' }}">
                    <span class="block font-semibold">{{ $step }}</span>
                    <span class="text-xs">{{ $when?->format('d M Y') ?? 'Waiting' }}</span>
                </li>
            @endforeach
        </ol>

        @if ($fund->proofs->isNotEmpty())
            <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($fund->proofs as $proof)
                    <x-proof-photo :proof="$proof" reportable />
                @endforeach
            </div>
        @else
            <p class="mt-6 text-sm text-slate-500">The organization has not uploaded a proof photo yet.</p>
        @endif
    </section>
@empty
    <div class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500">
        None of your slots have been used for a fund yet. Proof appears here after they are selected.
    </div>
@endforelse

{{ $funds->links() }}
@endsection
