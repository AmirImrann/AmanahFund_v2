<?php

namespace App\Http\Controllers;

use App\Models\FundRequest;
use App\Models\Proof;
use App\Models\ProofReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProofController extends Controller
{
    /**
     * Return approved requests belonging to the logged-in organization.
     */
    public function approvedRequests(Request $request)
    {
        $requests = FundRequest::where(
            'user_id',
            $request->user()->user_id
        )
            ->where('approval_status', 'Approved')
            // Proof can only show money that was actually released.
            ->whereHas('allocation')
            ->withCount('proofs')
            ->orderBy('request_date', 'desc')
            ->get([
                'fund_request_id',
                'title',
                'description',
                'amount_requested',
                'amount_approved',
                'approval_status',
                'request_date',
            ]);

        return response()->json([
            'message' => 'Approved requests retrieved successfully.',
            'data' => $requests,
        ], 200);
    }

    /**
     * Upload proof for an approved fund request.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'fund_request_id' => 'required|integer|exists:fund_requests,fund_request_id',
            'image_proof' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
            'description' => 'required|string|max:5000',
        ]);

        // Only allow the organization that owns the approved request.
        $fundRequest = FundRequest::where(
            'fund_request_id',
            $validated['fund_request_id']
        )
            ->where('user_id', $request->user()->user_id)
            ->where('approval_status', 'Approved')
            ->first();

        if (!$fundRequest) {
            return response()->json([
                'message' => 'The request was not found, does not belong to your organization, or has not been approved.',
            ], 403);
        }

        if ($fundRequest->organization?->status !== 'Active') {
            return response()->json([
                'message' => 'Your organization is suspended. Send an appeal with a new photo instead.',
            ], 403);
        }

        if (!$fundRequest->allocation()->exists()) {
            return response()->json([
                'message' => 'Funds have not been allocated to this request yet.',
            ], 422);
        }

        // SHA-256 fingerprint of the exact photo received.
        // It is used later to detect any change to the stored file.
        $fileHash = hash_file(
            'sha256',
            $request->file('image_proof')->getRealPath()
        );

        $sameProof = Proof::where('file_hash', $fileHash)->first();

        if ($sameProof) {
            // Tell the admin that someone tried to reuse this photo.
            ProofReport::firstOrCreate([
                'proof_id' => $sameProof->proof_id,
                'user_id' => null,
                'reason' => "System: {$fundRequest->organization->organization_name} tried to use this photo again for FR{$fundRequest->fund_request_id} ({$fundRequest->title}).",
            ]);

            return response()->json([
                'message' => 'This photo has already been submitted as proof. Please take a new photo.',
            ], 422);
        }

        // Save the image on Laravel's public storage disk.
        $imagePath = $request->file('image_proof')
            ->store('proofs', 'public');

        try {
            // The proofs table uses uploaded_at as its timestamp field.
            $proof = new Proof();
            $proof->fund_request_id = $fundRequest->fund_request_id;
            $proof->image_proof = $imagePath;
            $proof->description = $validated['description'];
            $proof->uploaded_at = now();
            $proof->file_hash = $fileHash;
            $proof->uploaded_by = $request->user()->user_id;
            $proof->save();
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($imagePath);
            throw $e;
        }

        return response()->json([
            'message' => 'Proof uploaded successfully.',
            'data' => [
                'proof_id' => $proof->proof_id,
                'fund_request_id' => $proof->fund_request_id,
                'image_proof' => $proof->image_proof,
                'description' => $proof->description,
                'uploaded_at' => $proof->uploaded_at,
            ],
        ], 201);
    }
}
