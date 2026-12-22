
<?php

use App\Http\Controllers\Admin\OrganizationController;
use App\Http\Controllers\Admin\TabungController;
use App\Http\Controllers\Admin\FundController;
use App\Http\Controllers\Admin\OperatingSupportController;
use App\Http\Controllers\DonorProofController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DonorController;
use App\Http\Controllers\FundDetailsController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DonationController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ProofReviewController;
use App\Http\Controllers\Admin\SuspensionController;
use App\Http\Controllers\ProofReportController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\Admin\OrganizationApplicationController;
use App\Http\Controllers\OrganizationRegistrationController;

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| Public New Organization Pages
|--------------------------------------------------------------------------
*/
// Public Organization Registration
Route::get('/organization/register', [
    OrganizationRegistrationController::class,
    'create'
])->name('organization.register');

Route::post('/organization/register', [
    OrganizationRegistrationController::class,
    'store'
])->name('organization.register.store');

Route::get('/organization/register/success', [
    OrganizationRegistrationController::class,
    'success'
])->name('organization.register.success');
// Organization Application Status and Resubmission
Route::get('/organization/application-status', [
    OrganizationRegistrationController::class,
    'statusForm'
])->name('organization.application-status');

Route::post('/organization/application-status', [
    OrganizationRegistrationController::class,
    'checkStatus'
])->middleware('throttle:10,1')->name('organization.application-status.check');

Route::post('/organization/application-resubmit', [
    OrganizationRegistrationController::class,
    'resubmit'
])->middleware('throttle:10,1')->name('organization.application-resubmit');


/*
|--------------------------------------------------------------------------
| Public Donor Pages
|--------------------------------------------------------------------------
*/

// Donor Homepage
Route::get('/', [DonorController::class, 'index'])
    ->name('donor.home');

// Organisation Details
Route::get('/organisations/{organization}', [DonorController::class, 'show'])
    ->name('donor.organizations.show');

// Public Fund Details: which donation slots paid for it, and the proof
Route::get('/funds/{fundRequest}', [FundDetailsController::class, 'show'])
    ->name('funds.show');


/*
|--------------------------------------------------------------------------
| Authenticated Dashboard
|--------------------------------------------------------------------------
*/

Route::get('/dashboard', function (Request $request) {

    if ($request->user()->role === 'Admin') {
        return redirect()->route('admin.dashboard');
    }

    if ($request->user()->role === 'Donor') {
        return app(DonorController::class)->dashboard();
    }

    return view('dashboard');

})->middleware('auth')->name('dashboard');


/*
|--------------------------------------------------------------------------
| Donor Donation and Stripe Payment Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    // Donor reports a suspicious proof photo
    Route::post('/proofs/{proof}/report', [ProofReportController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('proofs.report');

    // Donation Slot Selection
    Route::get(
        '/organisations/{organization}/donate',
        [DonorController::class, 'donate']
    )->name('donor.donate.create');


    // Create Stripe Checkout Session
    Route::post(
        '/organisations/{organization}/donate/stripe',
        [DonorController::class, 'createStripeCheckout']
    )->name('donor.stripe.checkout');


    // Stripe Payment Success Redirect
    Route::get(
        '/donation/stripe/success',
        [DonorController::class, 'stripeSuccess']
    )->name('donor.stripe.success');


    // Stripe Payment Cancellation
    Route::get(
        '/donation/stripe/cancel',
        [DonorController::class, 'stripeCancel']
    )->name('donor.stripe.cancel');

});


/*
|--------------------------------------------------------------------------
| Admin Management Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:Admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Admin Dashboard
        Route::get('/dashboard', DashboardController::class)->name('dashboard');


        // Proof Review
        Route::get('/proofs', [ProofReviewController::class, 'index'])
            ->name('proofs.index');

        Route::get('/proofs/{proof}', [ProofReviewController::class, 'show'])
            ->name('proofs.show');

        Route::post('/proofs/{proof}/review', [ProofReviewController::class, 'review'])
            ->name('proofs.review');


        // Temporary Suspensions and Appeals
        Route::get('/suspensions', [SuspensionController::class, 'index'])
            ->name('suspensions.index');

        Route::get('/suspensions/{suspension}', [SuspensionController::class, 'show'])
            ->name('suspensions.show');

        Route::post('/suspensions/{suspension}/appeal', [SuspensionController::class, 'answerAppeal'])
            ->name('suspensions.appeal');

        Route::post('/suspensions/{suspension}/lift', [SuspensionController::class, 'lift'])
            ->name('suspensions.lift');

        Route::post('/suspensions/{suspension}/extend', [SuspensionController::class, 'extend'])
            ->name('suspensions.extend');

        Route::post('/suspensions/{suspension}/deactivate', [SuspensionController::class, 'deactivate'])
            ->name('suspensions.deactivate');


        // Donation Management
        Route::get('/donations', [DonationController::class, 'index'])
            ->name('donations.index');


        // Reports
        Route::get('/reports', [ReportController::class, 'index'])
            ->name('reports.index');

        Route::get('/reports/export', [ReportController::class, 'export'])
            ->name('reports.export');


        // Organization Management
        Route::get('/organizations', [OrganizationController::class, 'index'])
            ->name('organizations.index');

        Route::get('/organizations/create', [OrganizationController::class, 'create'])
            ->name('organizations.create');

        Route::post('/organizations', [OrganizationController::class, 'store'])
            ->name('organizations.store');

        Route::get('/organizations/{organization}', [OrganizationController::class, 'show'])
            ->name('organizations.show');

        Route::get('/organizations/{organization}/edit', [OrganizationController::class, 'edit'])
            ->name('organizations.edit');

        Route::put('/organizations/{organization}', [OrganizationController::class, 'update'])
            ->name('organizations.update');

        Route::patch('/organizations/{organization}/status', [OrganizationController::class, 'toggleStatus'])
            ->name('organizations.status');


        // Tabung Management
        Route::get('/tabungs', [TabungController::class, 'index'])
            ->name('tabungs.index');

        Route::get('/tabungs/{tabung}', [TabungController::class, 'show'])
            ->name('tabungs.show');


        // Fund Request Management
        Route::get('/fund-requests', [FundController::class, 'index'])
            ->name('fund-requests.index');

        Route::get('/fund-requests/{fundRequest}', [FundController::class, 'show'])
            ->name('fund-requests.show');

        Route::post('/fund-requests/{fundRequest}/approve', [FundController::class, 'approve'])
            ->name('fund-requests.approve');

        Route::post('/fund-requests/{fundRequest}/reject', [FundController::class, 'reject'])
            ->name('fund-requests.reject');

        Route::post('/fund-requests/{fundRequest}/request-documents', [FundController::class, 'requestDocuments'])
            ->name('fund-requests.request-documents');

        Route::post('/fund-requests/{fundRequest}/allocate', [FundController::class, 'allocate'])
            ->name('fund-requests.allocate');


        // Operating Support Management
        Route::get('/operating-support', [OperatingSupportController::class, 'index'])
            ->name('operating-support.index');

        Route::get('/operating-support/transactions', [OperatingSupportController::class, 'transactions'])
            ->name('operating-support.transactions');

        Route::get('/operating-support/ledger', [OperatingSupportController::class, 'ledger'])
            ->name('operating-support.ledger');

        Route::get('/operating-support/settings', [OperatingSupportController::class, 'settings'])
            ->name('operating-support.settings');

        Route::put('/operating-support/settings', [OperatingSupportController::class, 'updateSettings'])
            ->name('operating-support.settings.update');

                    // Organization Application Management
        Route::get('/organization-applications', [OrganizationApplicationController::class, 'index'])
            ->name('organization-applications.index');

        Route::get('/organization-applications/{application}', [OrganizationApplicationController::class, 'show'])
            ->name('organization-applications.show');

        Route::get('/organization-applications/{application}/documents/{document}', [OrganizationApplicationController::class, 'downloadDocument'])
            ->name('organization-applications.documents.download');

        Route::post('/organization-applications/{application}/approve', [OrganizationApplicationController::class, 'approve'])
            ->name('organization-applications.approve');

        Route::post('/organization-applications/{application}/reject', [OrganizationApplicationController::class, 'reject'])
            ->name('organization-applications.reject');
        
    });


/*
|--------------------------------------------------------------------------
| Profile and Donor Proof Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    // Profile Management
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');


    // Donor Proofs
    Route::get('/donor/view-proofs', [DonorProofController::class, 'index'])
        ->name('donor.view-proofs');

    Route::get('/my-donations', [DonorController::class, 'myDonations'])
    ->name('donor.my-donations');

    Route::get('/my-donations/{transaction}', [DonorController::class, 'donationDetails'])
    ->name('donor.donation-details');

    Route::patch('/my-donations/{transaction}/visibility', [DonorController::class, 'updateVisibility'])
    ->name('donor.donations.visibility');

});

// Stripe Webhook - Stripe server authentication is handled by signature verification.
Route::post('/stripe/webhook', [StripeWebhookController::class, 'handle'])
    ->name('stripe.webhook');

/*
|--------------------------------------------------------------------------
| Breeze Authentication Routes
|--------------------------------------------------------------------------
*/

require __DIR__.'/auth.php';
