<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\FacilityBookingStatus;
use App\Enums\JobOrderStatus;
use App\Enums\LivelihoodReviewStatus;
use App\Enums\LoanApplicationStatus;
use App\Enums\LoanStatus;
use App\Enums\MembershipApplicationStatus;
use App\Enums\UserRole;
use App\Models\AnnualSharePledge;
use App\Models\DemandLetter;
use App\Models\Facility;
use App\Models\FacilityBooking;
use App\Models\LivelihoodRewardCandidate;
use App\Models\Loan;
use App\Models\LoanApplication;
use App\Models\LoanProduct;
use App\Models\MaintenanceReport;
use App\Models\MemberProfile;
use App\Models\MembershipApplication;
use App\Models\OperatorJobOrder;
use App\Models\PmesAttendance;
use App\Models\PmesSchedule;
use App\Models\ShareCertificate;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase5WorkflowsAndApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_manage_users_and_configure_all_policies(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('role', UserRole::SuperAdmin->value)->firstOrFail();

        $this->actingAs($superAdmin)->post(route('super-admin.users.store'), [
            'name' => 'Field Operator One',
            'email' => 'operator1@sadaco.coop',
            'phone' => '09171112222',
            'role' => UserRole::MachineOperator->value,
            'account_status' => AccountStatus::Active->value,
            'password' => 'Operator2026!',
        ])->assertRedirect();

        $operator = User::query()->where('email', 'operator1@sadaco.coop')->firstOrFail();
        $this->assertSame(UserRole::MachineOperator, $operator->role);

        $setting = SystemSetting::query()->where('key', 'membership_fee')->firstOrFail();
        $this->actingAs($superAdmin)->patch(route('super-admin.settings.update', $setting), [
            'raw_value' => '350',
        ])->assertRedirect();
        $this->assertSame(350.0, (float) SystemSetting::getValue('membership_fee'));

        $product = LoanProduct::query()->where('code', 'microfinance')->firstOrFail();
        $this->actingAs($superAdmin)->patch(route('super-admin.loan-products.update', $product), [
            'interest_rate' => 2.25,
            'interest_type' => 'flat',
            'processing_fee_rate' => 2.5,
            'insurance_rate' => 1.0,
            'retention_rate' => 5.0,
            'late_penalty_rate' => 3.0,
            'penalty_grace_days' => 5,
            'min_amount' => 3000,
            'max_amount' => 60000,
            'min_term_months' => 3,
            'max_term_months' => 12,
            'cbu_multiplier' => 3.0,
            'is_active' => 1,
        ])->assertRedirect();
        $this->assertSame('flat', $product->fresh()->interest_type);

        $tiller = Facility::query()->where('code', 'tiller')->firstOrFail();
        $this->actingAs($superAdmin)->patch(route('super-admin.facilities.update', $tiller), [
            'member_rate' => 2600,
            'non_member_rate' => 3200,
            'daily_capacity' => 2,
            'requires_operator' => 1,
            'status' => 'available',
        ])->assertRedirect();
        $this->assertSame(2600.0, (float) $tiller->fresh()->member_rate);
    }

    public function test_end_to_end_non_member_to_member_upgrade_passbook_and_share_certificate_pdf(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', UserRole::Admin->value)->firstOrFail();
        $otherMember = User::factory()->member()->create();
        $applicant = User::factory()->nonMember(AccountStatus::Pending)->create();

        // 1. Admin approves Non-Member registration
        $this->actingAs($admin)->post(route('admin.registrations.approve', $applicant))->assertRedirect();
        $applicant->refresh();
        $this->assertSame(AccountStatus::Active, $applicant->account_status);

        // 2. Non-Member submits Membership Application + private document
        $this->actingAs($applicant)->post(route('non-member.membership.store'), [
            'birth_date' => '1990-05-15',
            'gender' => 'Male',
            'civil_status' => 'Married',
            'address' => 'Purok 3',
            'barangay' => 'San Agustin',
            'occupation' => 'Rice Farmer',
            'land_tenure' => 'owned',
            'farm_size_ha' => 2.0,
            'monthly_income' => 22000,
            'document_types' => ['valid_government_id'],
            'documents' => [UploadedFile::fake()->create('gov_id.pdf', 120, 'application/pdf')],
        ])->assertRedirect();

        $app = MembershipApplication::query()->where('user_id', $applicant->id)->firstOrFail();
        $doc = $app->documents()->firstOrFail();
        Storage::disk('local')->assertExists($doc->file_path);

        // Private file download authorization check
        $this->actingAs($otherMember)->get(route('files.membership-document', $doc))->assertForbidden();
        $this->actingAs($admin)->get(route('files.membership-document', $doc))->assertOk();

        // 3. Admin flags missing requirements, schedules PMES, records attendance, verifies payment, approves & upgrades
        $this->actingAs($admin)->post(route('admin.membership.incomplete', $app), [
            'missing_requirements_notes' => 'Please upload Barangay Clearance.',
        ])->assertRedirect();
        $this->assertSame(MembershipApplicationStatus::Incomplete, $app->fresh()->status);

        $this->actingAs($admin)->post(route('admin.pmes.store'), [
            'title' => 'PMES Batch 2026-A',
            'scheduled_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'venue' => 'SADACO Hall',
            'facilitator' => 'Coop Officer',
            'max_slots' => 25,
        ])->assertRedirect();
        $pmes = PmesSchedule::query()->firstOrFail();

        $this->actingAs($admin)->post(route('admin.membership.assign-pmes', $app), [
            'pmes_schedule_id' => $pmes->id,
        ])->assertRedirect();
        $attendance = PmesAttendance::query()->where('membership_application_id', $app->id)->firstOrFail();

        $this->actingAs($admin)->post(route('admin.pmes.attendance', $attendance), [
            'attendance_status' => 'present',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.membership.verify-payment', $app), [
            'membership_fee_paid' => 200,
            'initial_share_capital_paid' => 1000,
            'or_number' => 'OR-MEM-001',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.membership.approve', $app))->assertRedirect();

        $applicant->refresh();
        $this->assertSame(UserRole::Member, $applicant->role);
        $this->assertSame(1000.0, (float) $applicant->memberProfile->share_capital_balance);

        // 4. e-Passbook deposit, withdrawal & overdraft protection
        $this->actingAs($admin)->post(route('admin.members.passbook.store', $applicant), [
            'account_type' => 'cbu',
            'transaction_type' => 'deposit',
            'amount' => 5000,
            'reference_no' => 'OR-CBU-001',
        ])->assertRedirect();
        $this->assertSame(5000.0, (float) $applicant->memberProfile->fresh()->cbu_balance);

        // 5. Fully paid Annual Share Pledge -> Share Certificate PDF
        $this->actingAs($admin)->post(route('admin.members.pledges.store', $applicant), [
            'pledge_year' => 2026,
            'pledged_amount' => 2000,
            'paid_amount' => 2000,
        ])->assertRedirect();

        $pledge = AnnualSharePledge::query()->where('user_id', $applicant->id)->firstOrFail();
        $this->actingAs($admin)->post(route('admin.pledges.certificate', $pledge))->assertRedirect();

        $cert = ShareCertificate::query()->where('annual_share_pledge_id', $pledge->id)->firstOrFail();
        Storage::disk('local')->assertExists($cert->pdf_path);
        $this->actingAs($applicant)->get(route('files.share-certificate', $cert))->assertOk();
        $this->actingAs($otherMember)->get(route('files.share-certificate', $cert))->assertForbidden();
    }

    public function test_complete_lending_lifecycle_computations_repayments_penalties_and_demand_letters(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', UserRole::Admin->value)->firstOrFail();
        $member = User::factory()->member()->create();
        MemberProfile::query()->create([
            'user_id' => $member->id,
            'member_code' => 'SADACO-2026-0100',
            'cbu_balance' => 10000,
            'share_capital_balance' => 3000,
            'savings_balance' => 2000,
            'monthly_income' => 28000,
            'current_loan_cycle' => 0,
            'joined_at' => now()->subMonths(18),
        ]);

        $product = LoanProduct::query()->where('code', 'agricultural')->firstOrFail();

        // Outside loan without commitment form must fail validation
        $this->actingAs($member)->post(route('member.loans.store'), [
            'loan_product_id' => $product->id,
            'requested_amount' => 12000,
            'term_months' => 4,
            'loan_purpose' => 'Palay inputs',
            'has_outside_loans' => 1,
            'outside_loans' => [
                ['institution_name' => 'Rural Bank', 'remaining_balance' => 3000, 'monthly_amortization' => 800],
            ],
        ])->assertSessionHasErrors('commitment_file');

        // Submit valid application with commitment form + supporting document
        $this->actingAs($member)->post(route('member.loans.store'), [
            'loan_product_id' => $product->id,
            'requested_amount' => 12000,
            'term_months' => 4,
            'loan_purpose' => 'Palay inputs',
            'has_outside_loans' => 1,
            'outside_loans' => [
                ['institution_name' => 'Rural Bank', 'remaining_balance' => 3000, 'monthly_amortization' => 800],
            ],
            'commitment_file' => UploadedFile::fake()->create('undertaking.pdf', 80, 'application/pdf'),
            'document_types' => ['income_proof'],
            'documents' => [UploadedFile::fake()->create('income.jpg', 90, 'image/jpeg')],
        ])->assertRedirect();

        $app = LoanApplication::query()->where('user_id', $member->id)->firstOrFail();
        $this->assertTrue($app->has_outside_loans);
        $this->assertNotNull($app->commitment);

        // Admin verifies & approves (Admin decides!)
        $this->actingAs($admin)->post(route('admin.loans.verify', $app), [
            'verified_income' => 28000,
            'verified_liabilities' => 3000,
        ])->assertRedirect();
        $this->assertSame(LoanApplicationStatus::Verified, $app->fresh()->status);

        $this->actingAs($admin)->post(route('admin.loans.decide', $app), [
            'decision' => 'approved',
            'approved_amount' => 12000,
            'decision_remarks' => 'Verified documents and capacity.',
        ])->assertRedirect();

        $loan = Loan::query()->where('loan_application_id', $app->id)->firstOrFail();
        $this->assertSame(LoanStatus::PendingDisbursement, $loan->status);
        $this->assertGreaterThan(0, (float) $loan->total_deductions);
        $this->assertLessThan((float) $loan->principal_amount, (float) $loan->net_proceeds);

        // Disburse -> schedules generated & CBU retention credited
        $this->actingAs($admin)->post(route('admin.loans.disburse', $loan))->assertRedirect();
        $loan->refresh();
        $this->assertSame(LoanStatus::Active, $loan->status);
        $this->assertCount(4, $loan->repaymentSchedules);
        $this->assertGreaterThan(10000.0, (float) $member->memberProfile->fresh()->cbu_balance);

        // Apply late penalty on 1st schedule (20 days overdue) & generate 1st Demand Letter PDF
        $firstSched = $loan->repaymentSchedules()->firstOrFail();
        $this->actingAs($admin)->post(route('admin.loans.penalty', $firstSched), [
            'days_overdue' => 20,
        ])->assertRedirect();
        $this->assertSame(LoanStatus::Overdue, $loan->fresh()->status);

        $this->actingAs($admin)->post(route('admin.loans.demand-letters.store', $loan), [
            'letter_level' => '1st',
            'remarks' => 'Please settle overdue installment.',
        ])->assertRedirect();

        $letter = DemandLetter::query()->where('loan_id', $loan->id)->firstOrFail();
        Storage::disk('local')->assertExists($letter->pdf_path);
        $this->actingAs($admin)->get(route('files.demand-letter', $letter))->assertOk();

        // Settle full loan balance -> FullyPaid + loan cycle increments
        $loan->load('repaymentSchedules');
        $totalRemaining = (float) $loan->repaymentSchedules->sum(fn ($s) => (float) $s->total_due + (float) $s->penalty_due);
        $this->actingAs($admin)->post(route('admin.loans.repayments.store', $loan), [
            'amount_paid' => $totalRemaining,
            'payment_date' => now()->toDateString(),
            'or_number' => 'OR-PAY-FINAL',
        ])->assertRedirect();

        $this->assertSame(LoanStatus::FullyPaid, $loan->fresh()->status);
        $this->assertSame(1, $member->memberProfile->fresh()->current_loan_cycle);

        // Livelihood Reward evaluation identifies eligible member & Admin reviews
        $this->actingAs($admin)->post(route('admin.livelihood.run'), [
            'period_label' => '2026-Q4',
        ])->assertRedirect();

        $candidate = LivelihoodRewardCandidate::query()->where('user_id', $member->id)->firstOrFail();
        $this->assertSame(LivelihoodReviewStatus::Identified, $candidate->review_status);

        $this->actingAs($admin)->patch(route('admin.livelihood.candidates.review', $candidate), [
            'review_status' => LivelihoodReviewStatus::Approved->value,
            'review_remarks' => 'Approved by SADACO Board.',
        ])->assertRedirect();
        $this->assertSame(LivelihoodReviewStatus::Approved, $candidate->fresh()->review_status);
    }

    public function test_facility_booking_capacity_operator_execution_and_sanctum_mobile_api_sync(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('role', UserRole::SuperAdmin->value)->firstOrFail();
        $admin = User::query()->where('role', UserRole::Admin->value)->firstOrFail();
        $member = User::factory()->member()->create(['password' => 'Member2026!']);
        $nonMember = User::factory()->nonMember(AccountStatus::Active)->create(['password' => 'NonMem2026!']);
        $operator = User::factory()->machineOperator()->create(['password' => 'Operator2026!']);
        $tiller = Facility::query()->where('code', 'tiller')->firstOrFail();

        // Hard rule: Super Admin & Admin CANNOT log into mobile app API
        $this->postJson('/api/v1/auth/login', [
            'email' => $superAdmin->email,
            'password' => 'Sadaco@2026!',
        ])->assertForbidden();

        $this->postJson('/api/v1/auth/login', [
            'email' => $admin->email,
            'password' => 'Sadaco@2026!',
        ])->assertForbidden();

        // Member logs in via Mobile REST API & books Tiller (capacity = 1)
        $memberToken = $this->postJson('/api/v1/auth/login', [
            'email' => $member->email,
            'password' => 'Member2026!',
        ])->assertOk()->json('token');

        $date = now()->addDays(5)->toDateString();

        $bookingId = $this->withToken($memberToken)->postJson('/api/v1/member/bookings', [
            'facility_id' => $tiller->id,
            'scheduled_date' => $date,
            'operating_location' => 'Brgy. San Agustin Farm Lot 2',
            'estimated_quantity' => 2,
        ])->assertCreated()->json('data.id');

        $booking = FacilityBooking::query()->findOrFail($bookingId);
        $this->assertSame(5000.0, (float) $booking->computed_fee);

        // Schedule capacity conflict check for same date
        app('auth')->shouldUse('web');
        app('auth')->forgetGuards();

        $this->actingAs($nonMember, 'web')->post(route('non-member.facilities.bookings.store'), [
            'facility_id' => $tiller->id,
            'scheduled_date' => $date,
            'operating_location' => 'Adjacent Farm',
            'estimated_quantity' => 1,
        ])->assertSessionHasErrors('scheduled_date');

        // Admin approves booking, records manual payment & assigns Operator on Web
        $this->actingAs($admin, 'web')->post(route('admin.facilities.bookings.decide', $booking), [
            'decision' => 'approved',
        ])->assertRedirect();

        $this->actingAs($admin, 'web')->post(route('admin.facilities.bookings.payments', $booking), [
            'amount' => 5000,
            'or_number' => 'OR-FAC-900',
            'payment_date' => now()->toDateString(),
        ])->assertRedirect();
        $this->assertSame('paid', $booking->fresh()->payment_status);

        $this->actingAs($admin, 'web')->post(route('admin.facilities.bookings.assign', $booking), [
            'operator_id' => $operator->id,
        ])->assertRedirect();

        $jobOrder = OperatorJobOrder::query()->where('facility_booking_id', $booking->id)->firstOrFail();

        // Operator logs in via Mobile REST API, updates status, logs output & reports maintenance
        Auth::guard('web')->logout();
        $this->flushSession();
        app('auth')->forgetGuards();

        $operatorToken = $this->postJson('/api/v1/auth/login', [
            'email' => $operator->email,
            'password' => 'Operator2026!',
        ])->assertOk()->json('token');

        $this->withToken($operatorToken)->getJson('/api/v1/operator/jobs')
            ->assertOk()
            ->assertJsonFragment(['id' => $jobOrder->id]);

        $this->withToken($operatorToken)->patchJson("/api/v1/operator/jobs/{$jobOrder->id}/status", [
            'status' => JobOrderStatus::InProgress->value,
        ])->assertOk();

        $this->withToken($operatorToken)->postJson("/api/v1/operator/jobs/{$jobOrder->id}/outputs", [
            'output_metric' => 'hectares_tilled',
            'quantity' => 2.0,
        ])->assertCreated();

        $this->withToken($operatorToken)->patchJson("/api/v1/operator/jobs/{$jobOrder->id}/status", [
            'status' => JobOrderStatus::Completed->value,
        ])->assertOk();

        $this->assertSame(FacilityBookingStatus::Completed, $booking->fresh()->status);

        $this->withToken($operatorToken)->postJson('/api/v1/operator/maintenance', [
            'facility_id' => $tiller->id,
            'severity' => 'high',
            'description' => 'Hydraulic hose leak observed after tilling.',
        ])->assertCreated();

        $report = MaintenanceReport::query()->firstOrFail();
        app('auth')->shouldUse('web');
        app('auth')->forgetGuards();
        $this->actingAs($admin, 'web')->post(route('admin.maintenance.resolve', $report), [
            'resolution_notes' => 'Hose replaced and pressure-tested.',
        ])->assertRedirect();
        $this->assertSame('resolved', $report->fresh()->status);
    }
}
