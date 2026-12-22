<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Tabung;
use App\Models\DonationSlot;
use App\Models\DonationTransaction;
use App\Models\PlatformSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class DonorController extends Controller
{
    /**
     * Display the donor homepage.
     */
    public function index(Request $request)
    {
        $search = trim($request->query('search', ''));

        $organizations = Organization::query()
            ->visibleToPublic()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('organization_name', 'like', "%{$search}%")
                        ->orWhere('organization_type', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderBy('organization_name')
            ->paginate(9)
            ->withQueryString();

        $organizationCount = Organization::visibleToPublic()->count();

        return view('donor.index', compact(
            'organizations',
            'organizationCount',
            'search'
        ));
    }

    /**
     * Display an organization's public details and active Tabungs.
     */
    public function show(Organization $organization)
    {
        abort_unless($organization->isVisibleToPublic(), 404);

        // Load all Tabungs belonging to this Organization.
        $organization->load('tabungs');

        // Only Active Tabungs can receive new donations.
        $tabungs = $organization->tabungs
            ->where('status', 'Active')
            ->values();

        // Closed Tabungs stay visible so past money can still be checked.
        $closedTabungs = $organization->tabungs
            ->where('status', '!=', 'Active')
            ->values();

        // Load approved fund requests for transparency.
        $fundRequests = $organization->fundRequests()
            ->with(['tabung', 'allocation'])
            ->withCount('proofs')
            ->where('approval_status', 'Approved')
            ->orderByDesc('reviewed_at')
            ->get();

        // IMPORTANT: Pass $tabungs to the Organization details view.
        return view('donor.organizations.show', compact(
            'organization',
            'tabungs',
            'closedTabungs',
            'fundRequests'
        ));
    }

    /**
     * Display donor dashboard.
     */
    public function dashboard()
    {
        $userId = auth()->id();

        $donations = DonationTransaction::query()
            ->where('user_id', $userId)
            ->whereNotNull('paid_at');

        $totalDonated = (clone $donations)->sum('total_amount');
        $totalSlots = (clone $donations)->sum('slot_quantity');
        $totalTransactions = (clone $donations)->count();

        // Slots already used for a fund request, and those with a proof photo.
        $ownSlots = DonationSlot::whereHas(
            'transaction',
            fn ($query) => $query->where('user_id', $userId)->successful()
        );

        $slotsUsed = (clone $ownSlots)->whereHas('slotAllocation')->count();

        $slotsWithProof = (clone $ownSlots)
            ->whereHas('slotAllocation.fundAllocation.fundRequest.proofs')
            ->count();

        $recentDonations = (clone $donations)
            ->with('tabung.organization')
            ->latest('paid_at')
            ->take(5)
            ->get();

        return view('donor.dashboard', compact(
            'totalDonated',
            'totalSlots',
            'totalTransactions',
            'slotsUsed',
            'slotsWithProof',
            'recentDonations'
        ));
    }

    /**
     * Display donation form with all active Tabungs.
     */
    public function donate(Organization $organization)
    {
        abort_unless(auth()->user()->role === 'Donor', 403);
        abort_unless($organization->isVisibleToPublic(), 404);

        if ($organization->isSuspended()) {
            return redirect()->route('donor.organizations.show', $organization);
        }

        $tabungs = Tabung::query()
            ->where('organization_id', $organization->organization_id)
            ->where('status', 'Active')
            ->orderBy('tabung_name')
            ->get();

        abort_if($tabungs->isEmpty(), 404, 'No active Tabungs are available.');

        return view('donor.donate', compact(
            'organization',
            'tabungs'
        ) + ['supportTipEnabled' => PlatformSetting::supportTipEnabled()]);
    }

    /**
     * Create Stripe Checkout Session for a selected Tabung.
     */
    public function createStripeCheckout(
        Request $request,
        Organization $organization
    ) {
        abort_unless(auth()->user()->role === 'Donor', 403);
        abort_unless($organization->isVisibleToPublic(), 404);

        if ($organization->isSuspended()) {
            return redirect()->route('donor.organizations.show', $organization);
        }

        $validated = $request->validate([
            'tabung_id' => [
                'required',
                'integer',
                'exists:tabungs,tabung_id',
            ],
            'slot_quantity' => [
                'required',
                'integer',
                'min:1',
                'max:1000',
            ],
            'show_name' => ['sometimes', 'boolean'],
            'support_amount' => [
                'nullable',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:' . config('amanahfund.max_support_tip'),
            ],
        ]);

        // Verify that the selected Tabung belongs to this Organization
        // and is still accepting donations.
        $tabung = Tabung::query()
            ->where('tabung_id', $validated['tabung_id'])
            ->where('organization_id', $organization->organization_id)
            ->where('status', 'Active')
            ->first();

        if (!$tabung) {
            return redirect()
                ->route('donor.donate.create', $organization)
                ->withInput()
                ->with(
                    'error',
                    'The selected Tabung is unavailable. Please select another active Tabung.'
                );
        }

        $quantity = (int) $validated['slot_quantity'];
        $totalAmount = $quantity * 10;

        // The rate always comes from the Tabung, never from the browser.
        $operatingCost = round($totalAmount * (float) $tabung->operating_cost_rate / 100, 2);
        $supportAmount = PlatformSetting::supportTipEnabled()
            ? (float) ($validated['support_amount'] ?? 0)
            : 0;

        $transaction = DonationTransaction::create([
            'user_id' => auth()->id(),
            'tabung_id' => $tabung->tabung_id,
            'transaction_reference' => 'AF-' . strtoupper(Str::random(12)),
            'slot_quantity' => $quantity,
            'total_amount' => $totalAmount,
            'operating_cost_rate' => $tabung->operating_cost_rate,
            'operating_cost_amount' => $operatingCost,
            'support_amount' => $supportAmount,
            'payment_method' => 'Stripe',
            'payment_status' => 'Pending',
            'payment_reference' => null,
            // Anonymous unless the donor chooses to show their name.
            'is_anonymous' => !$request->boolean('show_name'),
            'paid_at' => null,
        ]);

        try {
            $stripe = new \Stripe\StripeClient(
                config('services.stripe.secret')
            );

            $checkoutSession = $stripe->checkout->sessions->create([
                'mode' => 'payment',

                'line_items' => $this->checkoutItems($transaction, $organization, $tabung),

                'metadata' => [
                    'transaction_id' => (string) $transaction->transaction_id,
                    'transaction_reference' => $transaction->transaction_reference,
                    'organization_id' => (string) $organization->organization_id,
                    'tabung_id' => (string) $tabung->tabung_id,
                ],

                'success_url' => route('donor.stripe.success')
                    . '?session_id={CHECKOUT_SESSION_ID}',

                'cancel_url' => route('donor.stripe.cancel', [
                    'transaction_id' => $transaction->transaction_id,
                ]),
            ]);

            $transaction->update([
                'payment_reference' => $checkoutSession->id,
            ]);

            return redirect()->away($checkoutSession->url);

        } catch (\Throwable $e) {

            $transaction->update([
                'payment_status' => 'Failed',
            ]);

            Log::error('Stripe Checkout creation failed', [
                'transaction_id' => $transaction->transaction_id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->route('donor.donate.create', $organization)
                ->with('error', 'Unable to start payment. Please try again.');
        }
    }

    /**
     * The payment summary shown on Stripe, one line for each charge.
     */
    private function checkoutItems(
        DonationTransaction $transaction,
        Organization $organization,
        Tabung $tabung
    ): array {
        $item = fn (string $name, string $description, int $cents, int $quantity = 1) => [
            'price_data' => [
                'currency' => 'myr',
                'product_data' => ['name' => $name, 'description' => $description],
                'unit_amount' => $cents,
            ],
            'quantity' => $quantity,
        ];

        $items = [$item(
            'AmanahFund Donation Slots',
            $organization->organization_name . ' - ' . $tabung->tabung_name,
            1000,
            $transaction->slot_quantity
        )];

        if ($transaction->cents('operating_cost_amount') > 0) {
            $items[] = $item(
                "Operating cost ({$tabung->operatingCostLabel()})",
                'Goes to ' . $organization->organization_name,
                $transaction->cents('operating_cost_amount')
            );
        }

        if ($transaction->cents('support_amount') > 0) {
            $items[] = $item(
                'Support AmanahFund (optional)',
                'Helps run the platform',
                $transaction->cents('support_amount')
            );
        }

        return $items;
    }

    /**
     * Stripe success redirect.
     * The webhook remains responsible for confirming payment.
     */
    public function stripeSuccess(Request $request)
    {
        $transaction = DonationTransaction::with('tabung.organization')
            ->where('user_id', auth()->id())
            ->where('payment_reference', (string) $request->query('session_id'))
            ->first();

        return view('donor.stripe-pending', compact('transaction'));
    }

    /**
     * Handle cancelled Stripe payment.
     */
    public function stripeCancel(Request $request)
    {
        $transaction = DonationTransaction::where(
            'transaction_id',
            $request->query('transaction_id')
        )
            ->where('user_id', auth()->id())
            ->first();

        if ($transaction && $transaction->payment_status === 'Pending') {
            $transaction->update([
                'payment_status' => 'Cancelled',
            ]);
        }

        return redirect()
            ->route('dashboard')
            ->with('error', 'Payment was cancelled. You can try again.');
    }

    /**
     * Display donor donation history.
     */
    public function myDonations()
    {
        abort_unless(auth()->user()->role === 'Donor', 403);

        $donations = DonationTransaction::with([
            'tabung.organization',
            'slots'
        ])
            ->where('user_id', auth()->id())
            ->orderByDesc('created_at')
            ->paginate(10);

        $totalDonated = DonationTransaction::where('user_id', auth()->id())
            ->whereNotNull('paid_at')
            ->sum('total_amount');

        $totalTransactions = DonationTransaction::where('user_id', auth()->id())
            ->whereNotNull('paid_at')
            ->count();

        $totalSlots = DonationTransaction::where('user_id', auth()->id())
            ->whereNotNull('paid_at')
            ->sum('slot_quantity');

        return view('donor.my-donations', compact(
            'donations',
            'totalDonated',
            'totalTransactions',
            'totalSlots'
        ));
    }

    /**
     * Display individual donation transaction details
     * with random fund allocation tracking.
     */
    public function donationDetails($transaction)
    {
        abort_unless(auth()->user()->role === 'Donor', 403);

        $donation = DonationTransaction::with([
            'tabung.organization',
            'slots.slotAllocation.fundAllocation.fundRequest' => fn ($query) => $query
                ->withCount('proofs'),
        ])
            ->where('transaction_id', $transaction)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        return view('donor.donation-details', compact('donation'));
    }

    /**
     * Let the donor show or hide their name on public fund pages.
     */
    public function updateVisibility(Request $request, $transaction)
    {
        abort_unless(auth()->user()->role === 'Donor', 403);

        $validated = $request->validate([
            'show_name' => ['required', 'boolean'],
        ]);

        $donation = DonationTransaction::where('transaction_id', $transaction)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $donation->update(['is_anonymous' => !$validated['show_name']]);

        return back()->with(
            'success',
            $validated['show_name']
                ? 'Your name will now be shown beside these slots.'
                : 'These slots will now be shown as Anonymous.'
        );
    }
}
