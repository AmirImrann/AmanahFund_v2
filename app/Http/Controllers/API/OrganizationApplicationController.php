<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\OrganizationApplication;
use App\Models\OrganizationApplicationHistory;
use App\Models\User;
use App\Services\OrganizationApplicationMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class OrganizationApplicationController extends Controller
{
    public function store(
        Request $request,
        OrganizationApplicationMailer $mailer
    ) {
        $validated = $request->validate([
            'applicant_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
            'organization_name' => ['required', 'string', 'max:255'],
            'registration_no' => ['required', 'string', 'max:255'],
            'organization_type' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'contact_no' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string'],

            'registration_document' => [
                'required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240',
            ],

            'supporting_document' => [
                'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240',
            ],
        ]);

        $email = strtolower(trim($validated['email']));
        $registrationNo = trim($validated['registration_no']);

        if (
            Organization::where('registration_no', $registrationNo)->exists() ||
            User::where('email', $email)->exists()
        ) {
            throw ValidationException::withMessages([
                'email' => 'This email or organization registration number is already registered.',
            ]);
        }

        // A rejected application is revised on the website's status page, which asks for its password.
        if (OrganizationApplication::where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'An application already exists for this email address. Please use the application status page to check or revise it.',
            ]);
        }

        if (OrganizationApplication::where('registration_no', $registrationNo)->exists()) {
            throw ValidationException::withMessages([
                'registration_no' => 'This registration number is already used in another application.',
            ]);
        }

        $registrationPath = $request->file('registration_document')
            ->store('organization-applications', 'local');

        $supportingPath = $request->file('supporting_document')
            ?->store('organization-applications', 'local');

        try {
            $application = DB::transaction(function () use (
                $validated,
                $email,
                $registrationNo,
                $registrationPath,
                $supportingPath
            ) {
                $application = OrganizationApplication::create([
                    'applicant_name' => $validated['applicant_name'],
                    'email' => $email,
                    'password' => Hash::make($validated['password']),
                    'organization_name' => $validated['organization_name'],
                    'registration_no' => $registrationNo,
                    'organization_type' => $validated['organization_type'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'contact_no' => $validated['contact_no'] ?? null,
                    'description' => $validated['description'] ?? null,
                    'registration_document_path' => $registrationPath,
                    'supporting_document_path' => $supportingPath,
                    'status' => 'Pending',
                    'submitted_at' => now(),
                    'resubmission_count' => 0,
                ]);

                OrganizationApplicationHistory::create([
                    'application_id' => $application->application_id,
                    'action' => 'Submitted',
                    'previous_status' => null,
                    'new_status' => 'Pending',
                    'remarks' => 'Organization submitted a new application.',
                    'performed_by' => null,
                ]);

                return $application;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete(array_filter([$registrationPath, $supportingPath]));

            throw $exception;
        }

        $mailer->submitted($application);

        return response()->json([
            'message' => 'Your organization application has been submitted successfully.',
            'application' => [
                'application_id' => $application->application_id,
                'organization_name' => $application->organization_name,
                'email' => $application->email,
                'status' => $application->status,
                'submitted_at' => $application->submitted_at,
                'resubmission_count' => $application->resubmission_count,
            ],
        ], 201);
    }
}