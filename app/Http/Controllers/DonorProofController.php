<?php

namespace App\Http\Controllers;

use App\Models\DonationSlot;
use App\Models\FundRequest;
use Illuminate\Http\Request;

class DonorProofController extends Controller
{
    /**
     * Every fund that used this donor's slots, with its proof photos.
     */
    public function index(Request $request)
    {
        $donor = $request->user();

        abort_unless($donor->role === 'Donor', 403);

        $ownedByDonor = fn ($query) => $query->where('user_id', $donor->user_id);

        $funds = FundRequest::query()
            ->whereHas(
                'allocation.slotAllocations.donationSlot.transaction',
                $ownedByDonor
            )
            ->with([
                'organization',
                'tabung',
                'proofs' => fn ($query) => $query->latest('uploaded_at'),
                // Only this donor's own slots are loaded here.
                'allocation.slotAllocations' => fn ($query) => $query
                    ->whereHas('donationSlot.transaction', $ownedByDonor)
                    ->with('donationSlot.transaction'),
            ])
            ->orderByDesc('reviewed_at')
            ->paginate(5);

        // Paid slots that have not been selected for any fund yet.
        $waitingSlots = DonationSlot::query()
            ->whereDoesntHave('slotAllocation')
            ->whereHas(
                'transaction',
                fn ($query) => $query
                    ->where('user_id', $donor->user_id)
                    ->successful()
            )
            ->count();

        return view('donor.proofs', compact('funds', 'waitingSlots'));
    }
}
