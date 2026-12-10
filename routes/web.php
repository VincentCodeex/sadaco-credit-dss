<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Portal\AdminFacilityController;
use App\Http\Controllers\Portal\AdminLivelihoodController;
use App\Http\Controllers\Portal\AdminLoanController;
use App\Http\Controllers\Portal\AdminMembershipController;
use App\Http\Controllers\Portal\AdminPortalController;
use App\Http\Controllers\Portal\DssController;
use App\Http\Controllers\Portal\FacilityBookingController;
use App\Http\Controllers\Portal\GovernanceComplianceController;
use App\Http\Controllers\Portal\MemberLoanController;
use App\Http\Controllers\Portal\MemberPortalController;
use App\Http\Controllers\Portal\MemberProfileController;
use App\Http\Controllers\Portal\NonMemberActionController;
use App\Http\Controllers\Portal\NonMemberPortalController;
use App\Http\Controllers\Portal\OperatorActionController;
use App\Http\Controllers\Portal\OperatorPortalController;
use App\Http\Controllers\Portal\ReportExportController;
use App\Http\Controllers\Portal\SuperAdminActionController;
use App\Http\Controllers\Portal\SuperAdminPortalController;
use App\Http\Controllers\PrivateFileController;
use App\Models\Facility;
use App\Models\LoanProduct;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome', [
        'loanProducts' => LoanProduct::query()->where('is_active', true)->orderBy('name')->get(),
        'facilities' => Facility::query()->orderBy('name')->get(),
    ]);
})->name('home');

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.switch');
Route::get('/locale/{locale}', [LocaleController::class, 'update'])->name('locale.set');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1')->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:15,1')->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/registration-status', [AuthController::class, 'registrationStatus'])->name('registration.status');

    Route::prefix('files')->name('files.')->group(function (): void {
        Route::get('/membership-documents/{document}', [PrivateFileController::class, 'membershipDocument'])->name('membership-document');
        Route::get('/loan-documents/{document}', [PrivateFileController::class, 'loanDocument'])->name('loan-document');
        Route::get('/loan-commitments/{commitment}', [PrivateFileController::class, 'loanCommitment'])->name('loan-commitment');
        Route::get('/share-certificates/{certificate}', [PrivateFileController::class, 'shareCertificate'])->name('share-certificate');
        Route::get('/demand-letters/{letter}', [PrivateFileController::class, 'demandLetter'])->name('demand-letter');
        Route::get('/loan-disclosures/{loan}', [PrivateFileController::class, 'loanDisclosure'])->name('loan-disclosure');
    });

    Route::post('/dss/assessments/{assessment}/feedback', [DssController::class, 'storeShapFeedback'])
        ->middleware(['active.account', 'role:super_admin,admin'])
        ->name('dss.feedback.store');
});

Route::middleware(['auth', 'active.account', 'role:super_admin'])
    ->prefix('super-admin')
    ->name('super-admin.')
    ->group(function (): void {
        Route::get('/dashboard', [SuperAdminPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/users', [SuperAdminPortalController::class, 'users'])->name('users');
        Route::post('/users', [SuperAdminActionController::class, 'storeUser'])->name('users.store');
        Route::patch('/users/{user}', [SuperAdminActionController::class, 'updateUser'])->name('users.update');
        Route::get('/config', [SuperAdminPortalController::class, 'config'])->name('config');
        Route::patch('/settings/{setting}', [SuperAdminActionController::class, 'updateSetting'])->name('settings.update');
        Route::patch('/loan-products/{loanProduct}', [SuperAdminActionController::class, 'updateLoanProduct'])->name('loan-products.update');
        Route::patch('/facilities/{facility}', [SuperAdminActionController::class, 'updateFacility'])->name('facilities.update');
        Route::get('/dss', [SuperAdminPortalController::class, 'dss'])->name('dss');
        Route::post('/dss/retrain-csv', [DssController::class, 'retrainFromCsv'])->name('dss.retrain-csv');
        Route::post('/dss/retrain-db', [DssController::class, 'retrainFromDatabase'])->name('dss.retrain-db');
        Route::post('/dss/retrain-dev', [DssController::class, 'retrainSyntheticDev'])->name('dss.retrain-dev');
        Route::get('/dss/csv-template', [DssController::class, 'downloadCsvTemplate'])->name('dss.csv-template');
        Route::get('/livelihood', [SuperAdminPortalController::class, 'livelihood'])->name('livelihood');
        Route::patch('/livelihood/criteria/{criteria}', [SuperAdminActionController::class, 'updateLivelihoodCriteria'])->name('livelihood.criteria.update');
        Route::post('/livelihood/run', [SuperAdminActionController::class, 'runLivelihoodEvaluation'])->name('livelihood.run');
        Route::get('/reports', [SuperAdminPortalController::class, 'reports'])->name('reports');
        Route::get('/reports/export/{type}/{format}', [ReportExportController::class, 'export'])->name('reports.export');
        Route::get('/compliance-pack', [GovernanceComplianceController::class, 'caprPack'])->name('compliance-pack');
        Route::get('/audit', [SuperAdminPortalController::class, 'audit'])->name('audit');
    });

Route::middleware(['auth', 'active.account', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/dashboard', [AdminPortalController::class, 'dashboard'])->name('dashboard');

        Route::get('/registrations', [AdminPortalController::class, 'registrations'])->name('registrations');
        Route::post('/registrations/{user}/approve', [AdminMembershipController::class, 'approveRegistration'])->name('registrations.approve');
        Route::post('/registrations/{user}/reject', [AdminMembershipController::class, 'rejectRegistration'])->name('registrations.reject');

        Route::get('/membership', [AdminPortalController::class, 'membership'])->name('membership');
        Route::post('/pmes', [AdminMembershipController::class, 'storePmesSchedule'])->name('pmes.store');
        Route::post('/membership/{application}/incomplete', [AdminMembershipController::class, 'flagMissingRequirements'])->name('membership.incomplete');
        Route::post('/membership/{application}/assign-pmes', [AdminMembershipController::class, 'assignPmes'])->name('membership.assign-pmes');
        Route::post('/pmes-attendance/{attendance}', [AdminMembershipController::class, 'recordPmesAttendance'])->name('pmes.attendance');
        Route::post('/membership/{application}/verify-payment', [AdminMembershipController::class, 'verifyMembershipPayment'])->name('membership.verify-payment');
        Route::post('/membership/{application}/approve', [AdminMembershipController::class, 'approveMembership'])->name('membership.approve');

        Route::get('/members', [AdminPortalController::class, 'members'])->name('members');
        Route::post('/members/{member}/passbook', [AdminMembershipController::class, 'recordPassbookTransaction'])->name('members.passbook.store');
        Route::post('/members/{member}/pledges', [AdminMembershipController::class, 'storeAnnualPledge'])->name('members.pledges.store');
        Route::post('/pledges/{pledge}/certificate', [AdminMembershipController::class, 'issueShareCertificate'])->name('pledges.certificate');

        Route::get('/loans', [AdminPortalController::class, 'loans'])->name('loans');
        Route::post('/loan-applications/{application}/verify', [AdminLoanController::class, 'verifyApplication'])->name('loans.verify');
        Route::post('/loan-applications/{application}/assess', [DssController::class, 'assessApplication'])->name('loans.assess');
        Route::post('/loan-applications/{application}/decide', [AdminLoanController::class, 'decideApplication'])->name('loans.decide');
        Route::post('/loans/{loan}/disburse', [AdminLoanController::class, 'disburseLoan'])->name('loans.disburse');
        Route::post('/loans/{loan}/repayments', [AdminLoanController::class, 'recordRepayment'])->name('loans.repayments.store');
        Route::post('/loan-schedules/{schedule}/penalty', [AdminLoanController::class, 'applyLatePenalty'])->name('loans.penalty');
        Route::post('/loans/{loan}/demand-letters', [AdminLoanController::class, 'generateDemandLetter'])->name('loans.demand-letters.store');

        Route::get('/facilities', [AdminPortalController::class, 'facilities'])->name('facilities');
        Route::post('/facility-bookings/{booking}/decide', [AdminFacilityController::class, 'decideBooking'])->name('facilities.bookings.decide');
        Route::post('/facility-bookings/{booking}/payments', [AdminFacilityController::class, 'recordPayment'])->name('facilities.bookings.payments');
        Route::post('/facility-bookings/{booking}/assign-operator', [AdminFacilityController::class, 'assignOperator'])->name('facilities.bookings.assign');
        Route::post('/maintenance-reports/{report}/resolve', [AdminFacilityController::class, 'resolveMaintenance'])->name('maintenance.resolve');

        Route::get('/livelihood', [AdminPortalController::class, 'livelihood'])->name('livelihood');
        Route::post('/livelihood/run', [AdminLivelihoodController::class, 'runEvaluation'])->name('livelihood.run');
        Route::patch('/livelihood/candidates/{candidate}', [AdminLivelihoodController::class, 'reviewCandidate'])->name('livelihood.candidates.review');

        Route::get('/reports', [AdminPortalController::class, 'reports'])->name('reports');
        Route::get('/reports/export/{type}/{format}', [ReportExportController::class, 'export'])->name('reports.export');
        Route::get('/compliance-pack', [GovernanceComplianceController::class, 'caprPack'])->name('compliance-pack');
    });

Route::middleware(['auth', 'active.account', 'role:member'])
    ->prefix('member')
    ->name('member.')
    ->group(function (): void {
        Route::get('/dashboard', [MemberPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/passbook', [MemberPortalController::class, 'passbook'])->name('passbook');
        Route::get('/loans', [MemberPortalController::class, 'loans'])->name('loans');
        Route::post('/loans', [MemberLoanController::class, 'store'])->name('loans.store');
        Route::get('/facilities', [MemberPortalController::class, 'facilities'])->name('facilities');
        Route::post('/facilities/bookings', [FacilityBookingController::class, 'store'])->name('facilities.bookings.store');
        Route::get('/membership', [MemberPortalController::class, 'membership'])->name('membership');
        Route::get('/profile', [MemberPortalController::class, 'profile'])->name('profile');
        Route::patch('/profile', [MemberProfileController::class, 'update'])->name('profile.update');
        Route::post('/notifications/read', [MemberProfileController::class, 'markNotificationsRead'])->name('notifications.read');
    });

Route::middleware(['auth', 'active.account', 'role:non_member'])
    ->prefix('non-member')
    ->name('non-member.')
    ->group(function (): void {
        Route::get('/dashboard', [NonMemberPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/facilities', [NonMemberPortalController::class, 'facilities'])->name('facilities');
        Route::post('/facilities/bookings', [FacilityBookingController::class, 'store'])->name('facilities.bookings.store');
        Route::get('/membership', [NonMemberPortalController::class, 'membership'])->name('membership');
        Route::post('/membership', [NonMemberActionController::class, 'storeMembershipApplication'])->name('membership.store');
        Route::post('/membership/{application}/documents', [NonMemberActionController::class, 'uploadDocument'])->name('membership.documents.store');
    });

Route::middleware(['auth', 'active.account', 'role:machine_operator'])
    ->prefix('operator')
    ->name('operator.')
    ->group(function (): void {
        Route::get('/dashboard', [OperatorPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/jobs', [OperatorPortalController::class, 'jobs'])->name('jobs');
        Route::patch('/jobs/{jobOrder}/status', [OperatorActionController::class, 'updateJobStatus'])->name('jobs.status');
        Route::post('/jobs/{jobOrder}/outputs', [OperatorActionController::class, 'recordWorkOutput'])->name('jobs.outputs');
        Route::get('/history', [OperatorPortalController::class, 'history'])->name('history');
        Route::get('/maintenance', [OperatorPortalController::class, 'maintenance'])->name('maintenance');
        Route::post('/maintenance', [OperatorActionController::class, 'storeMaintenanceReport'])->name('maintenance.store');
    });
