@props(['organization'])
@if ($organization->isSuspended())
    <div role="status" class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
        <strong>This organization is under review.</strong>
        AmanahFund is checking a proof photo, so donations are paused. Past records stay open for you to check.
    </div>
@endif
