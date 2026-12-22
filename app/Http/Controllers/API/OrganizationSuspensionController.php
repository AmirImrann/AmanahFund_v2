<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\OrganizationSuspension;
use App\Models\Proof;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class OrganizationSuspensionController extends Controller
{
    /**
     * The current ban, or null. The mobile app shows it on the dashboard.
     */
    public function show(Request $request)
    {
        $suspension = $this->organization($request)->activeSuspension;

        return response()->json([
            'data' => $suspension ? [
                'suspension_id' => $suspension->suspension_id,
                'reason' => $suspension->reason,
                'fund_title' => $suspension->proof?->fundRequest?->title,
                'starts_at' => $suspension->starts_at,
                'ends_at' => $suspension->ends_at,
                'appeal_status' => $suspension->appeal_status,
                'appeal_message' => $suspension->appeal_message,
                'appeal_response' => $suspension->appeal_response,
            ] : null,
        ]);
    }

    /**
     * One appeal for each ban: an explanation and a new camera photo.
     */
    public function appeal(Request $request)
    {
        $organization = $this->organization($request);

        $validated = $request->validate([
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $hash = hash_file('sha256', $request->file('photo')->getRealPath());

        if (
            Proof::where('file_hash', $hash)->exists()
            || OrganizationSuspension::where('appeal_photo_hash', $hash)->exists()
        ) {
            return response()->json([
                'message' => 'This photo was already submitted. Please take a new photo.',
            ], 422);
        }

        $path = $request->file('photo')->store('proofs', 'public');

        try {
            $sent = DB::transaction(function () use ($organization, $validated, $path, $hash) {
                $suspension = OrganizationSuspension::active()
                    ->where('organization_id', $organization->organization_id)
                    ->lockForUpdate()
                    ->first();

                if (!$suspension || $suspension->appeal_status !== null) {
                    return false;
                }

                return $suspension->update([
                    'appeal_message' => $validated['message'],
                    'appeal_photo' => $path,
                    'appeal_photo_hash' => $hash,
                    'appealed_at' => now(),
                    'appeal_status' => 'Pending',
                ]);
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }

        if (!$sent) {
            Storage::disk('public')->delete($path);

            return response()->json([
                'message' => 'There is no ban to appeal, or you have already sent your appeal.',
            ], 422);
        }

        return response()->json(['message' => 'Appeal sent. The admin will review it.'], 201);
    }

    private function organization(Request $request): Organization
    {
        abort_unless($request->user()->role === 'Organization', 403, 'Unauthorized access.');

        return Organization::where('user_id', $request->user()->user_id)->firstOrFail();
    }
}
