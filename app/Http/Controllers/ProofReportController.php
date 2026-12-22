<?php

namespace App\Http\Controllers;

use App\Models\Proof;
use App\Models\ProofReport;
use Illuminate\Http\Request;

class ProofReportController extends Controller
{
    /**
     * A donor reports a proof photo that looks fake.
     */
    public function store(Request $request, Proof $proof)
    {
        abort_unless($request->user()->role === 'Donor', 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        // One report for each donor and photo.
        ProofReport::firstOrCreate(
            ['proof_id' => $proof->proof_id, 'user_id' => $request->user()->user_id],
            ['reason' => $validated['reason']]
        );

        return back()->with('success', 'Thank you. The admin will check this photo.');
    }
}
