<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\OrganizationSuspension;
use App\Models\Proof;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SuspensionController extends Controller
{
    public function index()
    {
        $suspensions = OrganizationSuspension::with('organization')
            // Open bans first, and those with an appeal at the top.
            ->orderByRaw('CASE WHEN resolved_at IS NULL THEN 0 ELSE 1 END')
            ->orderByRaw("CASE WHEN appeal_status = 'Pending' THEN 0 ELSE 1 END")
            ->latest('starts_at')
            ->paginate(15);

        return view('administrator.suspensions.index', compact('suspensions'));
    }

    public function show(OrganizationSuspension $suspension)
    {
        $suspension->load(['organization', 'proof.fundRequest', 'suspendedBy', 'resolvedBy']);

        return view('administrator.suspensions.show', [
            'suspension' => $suspension,
            'offences' => $suspension->organization->offenceCount(),
        ]);
    }

    /**
     * Accept the appeal (lifts the ban) or reject it (the ban continues).
     */
    public function answerAppeal(Request $request, OrganizationSuspension $suspension)
    {
        $validated = $request->validate([
            'answer' => ['required', 'in:Accepted,Rejected'],
            'response' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $suspension, $validated) {
            $suspension = $this->lockActive($suspension);
            abort_unless($suspension->appeal_status === 'Pending', 422, 'There is no appeal to answer.');

            $suspension->update([
                'appeal_status' => $validated['answer'],
                'appeal_response' => $validated['response'],
            ]);

            if ($validated['answer'] === 'Rejected') {
                return;
            }

            // The new camera photo becomes the verified proof for this fund.
            Proof::create([
                'fund_request_id' => $suspension->proof->fund_request_id,
                'image_proof' => $suspension->appeal_photo,
                'description' => $suspension->proof->description,
                'uploaded_at' => $suspension->appealed_at,
                'file_hash' => $suspension->appeal_photo_hash,
                'uploaded_by' => $suspension->organization->user_id,
                'review_status' => 'Verified',
                'reviewed_by' => $request->user()->user_id,
                'reviewed_at' => now(),
            ]);

            $suspension->proof->update(['review_status' => 'Replaced']);
            $this->close($request, $suspension, 'Cleared');
        });

        return $this->back($suspension, $validated['answer'] === 'Accepted'
            ? 'Appeal accepted. The ban is lifted and the new photo is now the proof.'
            : 'Appeal rejected. The ban continues until you lift it or deactivate the organization.');
    }

    /**
     * Lift the ban without an accepted appeal.
     */
    public function lift(Request $request, OrganizationSuspension $suspension)
    {
        $validated = $request->validate([
            'photo_result' => ['required', 'in:Verified,Retake'],
        ]);

        DB::transaction(function () use ($request, $suspension, $validated) {
            $suspension = $this->lockActive($suspension);
            $isGenuine = $validated['photo_result'] === 'Verified';

            $suspension->proof->update([
                'review_status' => $validated['photo_result'],
                'review_note' => $isGenuine ? null : $suspension->reason,
                'reviewed_by' => $request->user()->user_id,
                'reviewed_at' => now(),
            ]);

            if ($suspension->appeal_status === 'Pending') {
                $suspension->update([
                    'appeal_status' => 'Closed',
                    'appeal_response' => 'The ban was lifted by the admin.',
                ]);
            }

            // A genuine photo does not count as an offence.
            $this->close($request, $suspension, $isGenuine ? 'Cleared' : 'Served');
        });

        return $this->back($suspension, 'The ban is lifted.');
    }

    public function extend(Request $request, OrganizationSuspension $suspension)
    {
        $validated = $request->validate([
            'days' => ['required', Rule::in(config('amanahfund.suspension_days'))],
        ]);

        DB::transaction(function () use ($suspension, $validated) {
            $suspension = $this->lockActive($suspension);
            $from = $suspension->ends_at->isPast() ? now() : $suspension->ends_at;

            $suspension->update(['ends_at' => $from->copy()->addDays((int) $validated['days'])]);
        });

        return $this->back($suspension, "The ban is extended by {$validated['days']} days.");
    }

    /**
     * Confirmed fraud: close the ban and deactivate the account.
     */
    public function deactivate(Request $request, OrganizationSuspension $suspension)
    {
        DB::transaction(function () use ($request, $suspension) {
            $suspension = $this->lockActive($suspension);
            $this->close($request, $suspension, 'Deactivated');

            $user = $suspension->organization->user;
            $user->update(['status_acc' => false]);
            $user->tokens()->delete();
        });

        return $this->back($suspension, 'The organization is permanently deactivated.');
    }

    private function lockActive(OrganizationSuspension $suspension): OrganizationSuspension
    {
        Organization::whereKey($suspension->organization_id)->lockForUpdate()->firstOrFail();

        $locked = OrganizationSuspension::whereKey($suspension->suspension_id)
            ->lockForUpdate()->firstOrFail();

        abort_unless($locked->isActive(), 422, 'This ban is already finished.');

        return $locked;
    }

    private function close(Request $request, OrganizationSuspension $suspension, string $outcome): void
    {
        $suspension->update([
            'outcome' => $outcome,
            'resolved_by' => $request->user()->user_id,
            'resolved_at' => now(),
        ]);

        $suspension->organization->update([
            'status' => $outcome === 'Deactivated' ? 'Inactive' : 'Active',
        ]);
    }

    private function back(OrganizationSuspension $suspension, string $message)
    {
        return redirect()->route('admin.suspensions.show', $suspension)->with('success', $message);
    }
}
