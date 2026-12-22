@extends('layouts.public')
@section('title', $organization->organization_name)

@section('content')
<a href="{{ route('donor.home') }}#organizations" class="text-sm font-semibold text-teal-800 hover:underline">← All organizations</a>

<x-suspended-notice :organization="$organization" />

<section class="mt-4 overflow-hidden rounded-2xl border border-slate-200 bg-white">
    <div class="h-40 bg-teal-100 bg-cover bg-center"
         @if ($organization->cover_image) style="background-image:url('{{ asset('storage/' . $organization->cover_image) }}')" @endif></div>
    <div class="p-6">
        <div class="flex items-center gap-4">
            @if ($organization->profile_image)
                <img src="{{ asset('storage/' . $organization->profile_image) }}" alt="" class="h-16 w-16 rounded-xl object-cover">
            @else
                <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-2xl font-bold text-teal-800">{{ mb_strtoupper(mb_substr($organization->organization_name, 0, 1)) }}</span>
            @endif
            <div>
                <h1 class="text-2xl font-bold text-slate-900">{{ $organization->organization_name }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $organization->organization_type ?: 'Charitable organization' }}@if ($organization->registration_no) · Reg. no. {{ $organization->registration_no }}@endif</p>
            </div>
        </div>
        @if ($organization->description)
            <p class="mt-5 max-w-prose whitespace-pre-line text-sm leading-6 text-slate-700">{{ $organization->description }}</p>
        @endif
        <p class="mt-4 text-sm text-slate-500">{{ collect([$organization->address, $organization->contact_no])->filter()->join(' · ') }}</p>
    </div>
</section>

<section class="mt-10" id="tabungs">
    <h2 class="text-xl font-bold text-slate-900">{{ $organization->isSuspended() ? 'Tabungs' : 'Choose a Tabung' }}</h2>
    @unless ($organization->isSuspended())
        <p class="mt-1 text-sm text-slate-500">Your donation goes only to the Tabung you choose. Each slot is RM10.</p>
    @endunless

    <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
        @forelse ($tabungs as $tabung)
            <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-6">
                <h3 class="text-lg font-semibold text-slate-900">{{ $tabung->tabung_name }}</h3>
                @if ($tabung->description)
                    <p class="mt-2 text-sm leading-6 text-slate-600">{{ $tabung->description }}</p>
                @endif

                <p class="mt-4 text-sm"><strong class="text-lg text-slate-900">RM {{ number_format((float) $tabung->total_donation, 2) }}</strong>
                    {{ $tabung->target_amount ? 'of RM ' . number_format((float) $tabung->target_amount, 2) . ' target' : 'received' }}</p>
                @if ((float) $tabung->target_amount > 0)
                    <div class="mt-2 h-2 rounded-full bg-slate-100">
                        <div class="h-2 rounded-full bg-[#087f68]" style="width: {{ min(100, round((float) $tabung->total_donation / (float) $tabung->target_amount * 100)) }}%"></div>
                    </div>
                @endif
                <p class="mt-3 text-xs text-slate-500">RM {{ number_format((float) $tabung->total_allocated, 2) }} released to approved funds</p>
                @if ((float) $tabung->operating_cost_rate > 0)
                    <p class="mt-1 text-xs text-slate-500">{{ $tabung->operatingCostLabel() }} operating cost is added at payment</p>
                @endif

                <div class="mt-auto pt-5">
                    @if (! $organization->isSuspended() && (! auth()->check() || auth()->user()->role === 'Donor'))
                        <a href="{{ route('donor.donate.create', ['organization' => $organization, 'tabung_id' => $tabung->tabung_id]) }}"
                           class="block rounded-lg bg-[#087f68] px-5 py-3 text-center text-sm font-semibold text-white hover:bg-[#066b58]"
                           aria-label="Donate to {{ $tabung->tabung_name }}">Donate to this Tabung</a>
                    @endif
                </div>
            </article>
        @empty
            <p class="rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-500 md:col-span-2">This organization has no Tabung open for donations right now.</p>
        @endforelse
    </div>

    @if ($closedTabungs->isNotEmpty())
        <p class="mt-5 text-sm text-slate-500">Closed Tabungs:
            {{ $closedTabungs->map(fn ($t) => $t->tabung_name . ' (RM ' . number_format((float) $t->total_donation, 2) . ' received)')->join(', ') }}</p>
    @endif
</section>

<section class="mt-10">
    <h2 class="text-xl font-bold text-slate-900">How the money was used</h2>
    <p class="mt-1 text-sm text-slate-500">Open a fund to see which donation slots paid for it and the proof photos.</p>
    <div class="mt-5 divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white">
        @forelse ($fundRequests as $fund)
            <a href="{{ route('funds.show', $fund) }}" class="flex flex-col gap-3 p-5 hover:bg-slate-50 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="font-semibold text-slate-900">{{ $fund->title }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ $fund->tabung?->tabung_name }} · RM {{ number_format((float) $fund->amount_approved, 2) }}</p>
                </div>
                <x-status-pill :tone="! $fund->allocation ? 'slate' : ($fund->proofs_count ? 'green' : 'amber')">
                    {{ ! $fund->allocation ? 'Approved, not released' : ($fund->proofs_count ? 'Proof available' : 'Waiting for proof') }}
                </x-status-pill>
            </a>
        @empty
            <p class="p-6 text-sm text-slate-500">No fund has been approved for this organization yet.</p>
        @endforelse
    </div>
</section>
@endsection
