<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\OrganizationSuspension;
use App\Models\Proof;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProofReviewController extends Controller
{
    private const FILTERS = [
        '' => 'All',
        'Pending' => 'To review',
        'Reported' => 'Reported',
        'Suspicious' => 'Suspicious',
        'Retake' => 'New photo requested',
        'Verified' => 'Verified',
    ];

    public function index(Request $request)
    {
        $status = (string) $request->query('status', '');

        if (!array_key_exists($status, self::FILTERS)) {
            $status = '';
        }

        $proofs = Proof::query()
            ->with('fundRequest.organization')
            ->withCount('openReports')
            ->when($status === 'Reported', fn ($query) => $query->has('openReports'))
            ->when(
                $status !== '' && $status !== 'Reported',
                fn ($query) => $query->where('review_status', $status)
            )
            // Reported photos first, then the ones waiting for review.
            ->orderByDesc('open_reports_count')
            ->orderByRaw("CASE WHEN review_status = 'Pending' THEN 0 ELSE 1 END")
            ->latest('uploaded_at')
            ->paginate(12)
            ->withQueryString();

        return view('administrator.proofs.index', [
            'proofs' => $proofs,
            'status' => $status,
            'filters' => self::FILTERS,
        ]);
    }

    public function show(Proof $proof)
    {
        $proof->load(['fundRequest.organization', 'fundRequest.tabung', 'reports.user', 'reviewer']);
        $organization = $proof->fundRequest->organization;

        return view('administrator.proofs.show', [
            'proof' => $proof,
            'organization' => $organization,
            'offences' => $organization->offenceCount(),
            'suspension' => $organization->activeSuspension,
        ]);
    }

    /**
     * Save the admin's decision. A suspicious photo suspends the organization.
     */
    public function review(Request $request, Proof $proof)
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:Verified,Retake,Suspicious'],
            'note' => ['required_unless:decision,Verified', 'nullable', 'string', 'min:5', 'max:2000'],
            'days' => [
                'required_if:decision,Suspicious',
                'nullable',
                Rule::in(config('amanahfund.suspension_days')),
            ],
        ], [
            'note.required_unless' => 'Write a reason. The organization will read it in the app.',
            'days.required_if' => 'Choose how long the ban lasts.',
        ]);

        $suspended = DB::transaction(function () use ($validated, $proof, $request) {
            $organization = Organization::whereKey($proof->fundRequest->organization_id)
                ->lockForUpdate()->firstOrFail();

            if (OrganizationSuspension::active()->where('proof_id', $proof->proof_id)->exists()) {
                throw ValidationException::withMessages([
                    'decision' => 'This photo already has an open ban. Finish it from the Suspensions page.',
                ]);
            }

            $adminId = $request->user()->user_id;

            $proof->update([
                'review_status' => $validated['decision'],
                'review_note' => $validated['note'] ?? null,
                'reviewed_by' => $adminId,
                'reviewed_at' => now(),
            ]);

            $proof->openReports()->update(['resolved_at' => now()]);

            // An organization can only have one ban at a time.
            if ($validated['decision'] !== 'Suspicious' || $organization->status !== 'Active') {
                return false;
            }

            OrganizationSuspension::create([
                'organization_id' => $organization->organization_id,
                'proof_id' => $proof->proof_id,
                'reason' => $validated['note'],
                'suspended_by' => $adminId,
                'starts_at' => now(),
                'ends_at' => now()->addDays((int) $validated['days']),
            ]);

            $organization->update(['status' => 'Suspended']);

            return true;
        });

        return redirect()->route('admin.proofs.show', $proof)->with('success', match (true) {
            $suspended => "The organization is suspended for {$validated['days']} days.",
            $validated['decision'] === 'Suspicious' => 'Photo marked as suspicious. The organization is already suspended or inactive, so no new ban was added.',
            $validated['decision'] === 'Retake' => 'The organization has been asked for a new photo.',
            default => 'Photo verified.',
        });
    }
}
