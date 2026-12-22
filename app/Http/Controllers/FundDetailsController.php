<?php

namespace App\Http\Controllers;

use App\Models\DonationSlotAllocation;
use App\Models\FundRequest;

class FundDetailsController extends Controller
{
    /**
     * Public page for one approved fund request: the randomly selected
     * donation slots that paid for it, and the proof of how it was used.
     */
    public function show(FundRequest $fundRequest)
    {
        abort_unless($fundRequest->approval_status === 'Approved', 404);

        $fundRequest->load(['organization', 'tabung', 'category', 'allocation', 'proofs']);

        abort_unless($fundRequest->organization?->isVisibleToPublic(), 404);

        $slots = DonationSlotAllocation::query()
            ->with('donationSlot.transaction.donor')
            ->where('allocation_id', $fundRequest->allocation?->allocation_id ?? 0)
            ->orderBy('slot_id')
            ->paginate(20);

        // Slots in this fund that belong to the signed-in donor.
        $mySlotCount = auth()->check() && $fundRequest->allocation
            ? $fundRequest->allocation->slotAllocations()
                ->whereHas(
                    'donationSlot.transaction',
                    fn ($query) => $query->where('user_id', auth()->id())
                )
                ->count()
            : 0;

        return view('funds.show', compact('fundRequest', 'slots', 'mySlotCount'));
    }
}
