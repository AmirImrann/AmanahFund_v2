<?php

namespace App\Http\Controllers;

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

class OrganizationRegistrationController extends Controller
{
    public function create()
    {
        return view('organization.register');
    }

    public function store(
        Request $request,
        OrganizationApplicationMailer $mailer
    ) {
        $validated = $request->validate([
            'applicant_name' => ['required', 'string', 'max:255'],
            'organization_name' => ['required', 'string', 'max:255'],
            'registration_no' => ['required', 'string', 'max:255'],
            'organization_type' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'contact_no' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:5000'],
            'description' => ['nullable', 'string', 'max:5000'],
            'registration_document' => [
                'required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'
            ],
            'supporting_document' => [
                'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'
            ],
            'terms' => ['accepted'],
        ], [
            'password.confirmed' => 'The password confirmation does not match.',
            'registration_document.required' => 'Please upload your organisation registration document.',
            'terms.accepted' => 'You must agree to the application declaration.',
        ]);

        $email = strtolower(trim($validated['email']));
        $registrationNo = trim($validated['registration_no']);

        if (User::where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'This email address is already registered to an existing account.',
            ]);
        }

        if (Organization::where('registration_no', $registrationNo)->exists()) {
            throw ValidationException::withMessages([
                'registration_no' => 'This organisation registration number is already registered.',
            ]);
        }

        // A rejected application is revised on the status page, which asks for its password.
        if (OrganizationApplication::where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'An application already exists for this email address. Please use the application status page to check or revise it.',
            ]);
        }

        if (OrganizationApplication::where('registration_no', $registrationNo)->exists()) {
            throw ValidationException::withMessages([
                'registration_no' => 'This registration number has already been used in another application.',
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
                    'organization_name' => trim($validated['organization_name']),
                    'registration_no' => $registrationNo,
                    'organization_type' => $validated['organization_type'],
                    'address' => $validated['address'],
                    'contact_no' => $validated['contact_no'],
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
                    'remarks' => 'Organization submitted a new application through the AmanahFund website.',
                    'performed_by' => null,
                ]);

                return $application;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete(array_filter([$registrationPath, $supportingPath]));

            throw $exception;
        }

        $mailer->submitted($application);

        return redirect()
            ->route('organization.register.success')
            ->with('application_reference', $application->application_id)
            ->with('application_email', $application->email);
    }

    public function success()
    {
        if (!session()->has('application_reference')) {
            return redirect()->route('organization.register');
        }

        return view('organization.register-success');
    }

    /**
     * Application status page. Shows the application only after the applicant
     * proves it is theirs in checkStatus().
     */
    public function statusForm(Request $request)
    {
        if ($request->boolean('close')) {
            $request->session()->forget('checked_application');

            return redirect()->route('organization.application-status');
        }

        return view('organization.application-status', [
            'application' => $this->checkedApplication($request),
        ]);
    }

    /**
     * Check the reference number, email and application password.
     */
    public function checkStatus(Request $request)
    {
        $validated = $request->validate([
            'application_id' => ['required', 'integer', 'min:1'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $request->session()->forget('checked_application');

        $application = OrganizationApplication::where('application_id', $validated['application_id'])
            ->where('email', strtolower(trim($validated['email'])))
            ->first();

        // One message for every mistake, so nobody can guess which part is right.
        if (!$application || !Hash::check($validated['password'], $application->password)) {
            throw ValidationException::withMessages([
                'application_id' => 'The reference number, email or password is incorrect.',
            ]);
        }

        $request->session()->put('checked_application', [
            'id' => $application->application_id,
            'until' => now()->addMinutes(30)->timestamp,
        ]);

        return redirect()->route('organization.application-status');
    }

    /**
     * Send a rejected application back to the admin with corrected details.
     */
    public function resubmit(
        Request $request,
        OrganizationApplicationMailer $mailer
    ) {
        $application = $this->checkedApplication($request);

        if (!$application) {
            return redirect()
                ->route('organization.application-status')
                ->withErrors(['application_id' => 'Please check your application again before resubmitting.']);
        }

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'applicant_name' => ['required', 'string', 'max:255'],
            'organization_name' => ['required', 'string', 'max:255'],
            'registration_no' => ['required', 'string', 'max:255'],
            'organization_type' => ['required', 'string', 'max:255'],
            'contact_no' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:5000'],
            'description' => ['nullable', 'string', 'max:5000'],
            'registration_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'supporting_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'new_password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (!Hash::check($validated['current_password'], $application->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'The current application password is incorrect.',
            ]);
        }

        $registrationNo = trim($validated['registration_no']);

        $numberIsTaken = Organization::where('registration_no', $registrationNo)->exists()
            || OrganizationApplication::where('registration_no', $registrationNo)
                ->where('application_id', '!=', $application->application_id)
                ->exists();

        if ($numberIsTaken) {
            throw ValidationException::withMessages([
                'registration_no' => 'This registration number is already used by another organization.',
            ]);
        }

        $changes = [
            'applicant_name' => $validated['applicant_name'],
            'organization_name' => trim($validated['organization_name']),
            'registration_no' => $registrationNo,
            'organization_type' => $validated['organization_type'],
            'address' => $validated['address'],
            'contact_no' => $validated['contact_no'],
            'description' => $validated['description'] ?? null,
            'status' => 'Resubmitted',
            'rejection_reason' => null,
            'admin_feedback' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'submitted_at' => now(),
        ];

        if (!empty($validated['new_password'])) {
            $changes['password'] = Hash::make($validated['new_password']);
        }

        $newFiles = [];
        $oldFiles = [];

        foreach (['registration_document', 'supporting_document'] as $document) {
            if ($request->hasFile($document)) {
                $path = $request->file($document)->store('organization-applications', 'local');
                $newFiles[] = $path;
                $oldFiles[] = $application->{$document . '_path'};
                $changes[$document . '_path'] = $path;
            }
        }

        try {
            DB::transaction(function () use ($application, $changes) {
                $locked = OrganizationApplication::where('application_id', $application->application_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->status !== 'Rejected') {
                    throw ValidationException::withMessages([
                        'application_id' => 'Only rejected applications can be resubmitted.',
                    ]);
                }

                $locked->update($changes + [
                    'resubmission_count' => $locked->resubmission_count + 1,
                ]);

                OrganizationApplicationHistory::create([
                    'application_id' => $locked->application_id,
                    'action' => 'Resubmitted',
                    'previous_status' => 'Rejected',
                    'new_status' => 'Resubmitted',
                    'remarks' => 'Organization submitted a revised application through the application status page.',
                    'performed_by' => null,
                    'metadata' => ['resubmission_count' => $locked->resubmission_count],
                ]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($newFiles);

            throw $exception;
        }

        // Delete replaced documents only after everything is saved.
        Storage::disk('local')->delete(array_filter($oldFiles));

        $mailer->resubmitted($application->refresh());

        return redirect()
            ->route('organization.application-status')
            ->with('success', 'Your revised application has been submitted. The admin will review it again.');
    }

    /**
     * The application this visitor has already proved is theirs, for 30 minutes.
     */
    private function checkedApplication(Request $request): ?OrganizationApplication
    {
        $checked = $request->session()->get('checked_application');

        if (!$checked || $checked['until'] < now()->timestamp) {
            return null;
        }

        return OrganizationApplication::find($checked['id']);
    }
}