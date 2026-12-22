<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DonationTransaction;
use Illuminate\Http\Request;

class DonationController extends Controller
{
    private const STATUSES = ['Successful', 'Pending', 'Cancelled', 'Failed'];

    /**
     * Monitor every donation transaction.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status', '');

        if (!in_array($status, self::STATUSES, true)) {
            $status = '';
        }

        $donations = DonationTransaction::query()
            ->with(['donor', 'tabung.organization'])
            ->withCount([
                'slots as used_slots_count' => fn ($query) => $query->whereHas('slotAllocation'),
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('transaction_reference', 'like', "%{$search}%")
                        ->orWhereHas('donor', fn ($d) => $d->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('tabung', fn ($t) => $t->where('tabung_name', 'like', "%{$search}%"))
                        ->orWhereHas(
                            'tabung.organization',
                            fn ($o) => $o->where('organization_name', 'like', "%{$search}%")
                        );
                });
            })
            ->when($status !== '', fn ($query) => $query->where('payment_status', $status))
            ->latest('transaction_id')
            ->paginate(15)
            ->withQueryString();

        return view('administrator.donations.index', [
            'donations' => $donations,
            'search' => $search,
            'status' => $status,
            'statuses' => self::STATUSES,
            'totalDonated' => DonationTransaction::successful()->sum('total_amount'),
            'totalSlots' => DonationTransaction::successful()->sum('slot_quantity'),
            'operatingCostTotal' => DonationTransaction::successful()->sum('operating_cost_amount'),
            'donorCount' => DonationTransaction::successful()->distinct()->count('user_id'),
        ]);
    }
}
