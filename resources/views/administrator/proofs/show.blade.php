@extends('layouts.admin')

@section('content')
<a href="{{ route('admin.proofs.index') }}" class="text-sm text-teal-700 hover:underline">← Back to Proof Review</a>
<h1 class="mb-6 mt-4 text-2xl font-bold text-slate-900">{{ $proof->fundRequest->title }}</h1>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
    <div class="space-y-6">
        <x-proof-photo :proof="$proof" />

        <div class="rounded-2xl border border-slate-200 bg-white p-6 text-sm shadow-sm">
            <h2 class="mb-3 font-semibold text-slate-900">Reports ({{ $proof->reports->count() }})</h2>
            @forelse ($proof->reports->sortByDesc('created_at') as $report)
                <div class="border-b border-slate-100 py-3 last:border-0">
                    <p class="break-words text-slate-800">{{ $report->reason }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $report->user?->name ?? 'Automatic check' }} · {{ $report->created_at->format('d M Y, h:i A') }}{{ $report->resolved_at ? ' · Reviewed' : '' }}</p>
                </div>
            @empty
                <p class="text-slate-500">Nobody has reported this photo.</p>
            @endforelse
        </div>
    </div>

    <div class="space-y-6">
        <dl class="grid grid-cols-2 gap-4 rounded-2xl border border-slate-200 bg-white p-6 text-sm shadow-sm">
            <div><dt class="text-slate-500">Organization</dt><dd class="font-semibold"><a href="{{ route('admin.organizations.show', $organization) }}" class="text-teal-700 hover:underline">{{ $organization->organization_name }}</a></dd></div>
            <div><dt class="text-slate-500">Status</dt><dd class="font-semibold">{{ $organization->status }}</dd></div>
            <div><dt class="text-slate-500">Fund request</dt><dd class="font-semibold"><a href="{{ route('admin.fund-requests.show', $proof->fundRequest) }}" class="text-teal-700 hover:underline">FR{{ $proof->fund_request_id }}</a></dd></div>
            <div><dt class="text-slate-500">Offences so far</dt><dd class="font-semibold">{{ $offences }}</dd></div>
            @if ($proof->reviewed_at)
                <div class="col-span-2"><dt class="text-slate-500">Last decision</dt><dd class="font-semibold">{{ $proof->reviewLabel()[0] }}, {{ $proof->reviewed_at->format('d M Y') }}{{ $proof->reviewer ? ' by ' . $proof->reviewer->name : '' }}</dd>@if ($proof->review_note)<dd class="mt-1 break-words text-slate-600">{{ $proof->review_note }}</dd>@endif</div>
            @endif
        </dl>

        @if ($suspension?->proof_id === $proof->proof_id)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-900">
                <p>This photo has an open ban until {{ $suspension->ends_at->format('d M Y') }}.</p>
                <a href="{{ route('admin.suspensions.show', $suspension) }}" class="mt-3 inline-block font-semibold underline">Manage the ban</a>
            </div>
        @elseif ($proof->review_status !== 'Replaced')
            <form method="POST" action="{{ route('admin.proofs.review', $proof) }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
                  x-data="{ decision: @js(old('decision', 'Verified')) }">
                @csrf
                <h2 class="font-semibold text-slate-900">Your decision</h2>
                @if ($errors->any())<p role="alert" class="text-sm text-red-700">{{ $errors->first() }}</p>@endif

                <fieldset class="space-y-3 text-sm">
                    <legend class="sr-only">Decision</legend>
                    @foreach ([
                        'Verified' => ['Verified', 'The photo matches the fund.'],
                        'Retake' => ['Ask for a new photo', 'It is unclear or does not match. No ban.'],
                        'Suspicious' => ['Suspicious', 'It may be fake, edited or reused. Suspends the organization.'],
                    ] as $value => [$label, $help])
                        <label class="flex cursor-pointer gap-3 rounded-lg border border-slate-200 p-3 hover:bg-slate-50">
                            <input type="radio" name="decision" value="{{ $value }}" x-model="decision" class="mt-0.5 text-teal-600">
                            <span><strong class="block">{{ $label }}</strong><span class="text-slate-500">{{ $help }}</span></span>
                        </label>
                    @endforeach
                </fieldset>

                <div x-show="decision !== 'Verified'">
                    <label for="note" class="text-sm font-medium text-slate-700">Reason (the organization will read this)</label>
                    <textarea id="note" name="note" rows="3" maxlength="2000" :required="decision !== 'Verified'" class="mt-1 w-full rounded-lg border-slate-300 text-sm">{{ old('note') }}</textarea>
                </div>

                @if ($organization->status === 'Active')
                    <div x-show="decision === 'Suspicious'">
                        <label for="days" class="text-sm font-medium text-slate-700">Ban length</label>
                        <select id="days" name="days" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                            @foreach (config('amanahfund.suspension_days') as $days)<option value="{{ $days }}" @selected((int) old('days') === $days)>{{ $days }} days</option>@endforeach
                        </select>
                        @if ($offences + 1 >= config('amanahfund.max_offences'))
                            <p class="mt-2 text-sm text-red-700">This would be offence number {{ $offences + 1 }}. Consider permanent deactivation after investigating.</p>
                        @endif
                    </div>
                @else
                    <input type="hidden" name="days" value="{{ config('amanahfund.suspension_days')[0] }}">
                    <p x-show="decision === 'Suspicious'" class="text-sm text-slate-500">The organization is already {{ strtolower($organization->status) }}, so no new ban will be added.</p>
                @endif

                <button class="rounded-lg bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-700">Save decision</button>
            </form>
        @endif
    </div>
</div>
@endsection
