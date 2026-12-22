<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DonationTransaction;
use App\Models\FundAllocation;
use App\Models\FundRequest;
use App\Models\Organization;
use App\Models\OrganizationApplication;
use App\Models\OrganizationSuspension;
use App\Models\Proof;
use App\Models\Tabung;

class DashboardController extends Controller
{
    public function __invoke()
    {
        return view('administrator.dashboard', [
            'organizationCount' => Organization::count(),
            'tabungCount' => Tabung::count(),
            'totalDonated' => DonationTransaction::successful()->sum('total_amount'),
            'totalAllocated' => FundAllocation::sum('allocated_amount'),
            'pendingRequests' => FundRequest::where('approval_status', 'Pending')->count(),
            'awaitingAllocation' => FundRequest::where('approval_status', 'Approved')
                ->whereDoesntHave('allocation')->count(),
            'pendingApplications' => OrganizationApplication::whereIn('status', ['Pending', 'Resubmitted'])->count(),
            'awaitingProof' => FundRequest::whereHas('allocation')
                ->whereDoesntHave('proofs')->count(),
            'proofsToReview' => Proof::where('review_status', 'Pending')
                ->orHas('openReports')->count(),
            'openAppeals' => OrganizationSuspension::active()
                ->where('appeal_status', 'Pending')->count(),
            'endedBans' => OrganizationSuspension::active()
                ->where('ends_at', '<=', now())->count(),
            'recentDonations' => DonationTransaction::successful()
                ->with(['donor', 'tabung.organization'])
                ->latest('paid_at')->take(5)->get(),
        ]);
    }
}
