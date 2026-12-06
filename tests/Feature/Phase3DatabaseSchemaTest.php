<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\FacilityBookingStatus;
use App\Enums\JobOrderStatus;
use App\Enums\LivelihoodReviewStatus;
use App\Enums\LoanApplicationStatus;
use App\Enums\LoanStatus;
use App\Enums\MembershipApplicationStatus;
use App\Enums\RiskLevel;
use App\Enums\UserRole;
use App\Models\AnnualSharePledge;
use App\Models\AuditLog;
use App\Models\DemandLetter;
use App\Models\Facility;
use App\Models\FacilityBooking;
use App\Models\FacilityPayment;
use App\Models\JobWorkOutput;
use App\Models\LivelihoodRewardCandidate;
use App\Models\LivelihoodRewardCriteria;
use App\Models\LivelihoodRewardRun;
use App\Models\Loan;
use App\Models\LoanApplication;
use App\Models\LoanCommitment;
use App\Models\LoanDeduction;
use App\Models\LoanDocument;
use App\Models\LoanPenalty;
use App\Models\LoanProduct;
use App\Models\LoanRepayment;
use App\Models\LoanRepaymentSchedule;
use App\Models\LoanRiskAssessment;
use App\Models\MaintenanceReport;
use App\Models\MemberProfile;
use App\Models\MembershipApplication;
use App\Models\MembershipDocument;
use App\Models\MlModelRun;
use App\Models\OperatorJobOrder;
use App\Models\OutsideLoan;
use App\Models\PassbookTransaction;
use App\Models\PmesAttendance;
use App\Models\PmesSchedule;
use App\Models\ShareCertificate;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Phase3DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_sadaco_tables_exist_after_migration(): void
    {
        $expectedTables = [
            'users',
            'personal_access_tokens',
            'notifications',
            'system_settings',
            'audit_logs',
            'member_profiles',
            'membership_applications',
            'membership_documents',
            'pmes_schedules',
            'pmes_attendances',
            'annual_share_pledges',
            'share_certificates',
            'passbook_transactions',
            'loan_products',
            'loan_applications',
            'loan_documents',
            'outside_loans',
            'loan_commitments',
            'ml_model_runs',
            'loan_risk_assessments',
            'loans',
            'loan_deductions',
            'loan_repayment_schedules',
            'loan_repayments',
            'loan_penalties',
            'demand_letters',
            'facilities',
            'facility_bookings',
            'facility_payments',
            'operator_job_orders',
            'job_work_outputs',
            'maintenance_reports',
            'livelihood_reward_criteria',
            'livelihood_reward_runs',
            'livelihood_reward_candidates',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing expected table: {$table}");
        }
    }

    public function test_default_seeders_are_idempotent_and_seed_no_fake_transactions(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseHas('users', [
            'email' => 'superadmin@sadaco.coop',
            'role' => UserRole::SuperAdmin->value,
            'account_status' => AccountStatus::Active->value,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'admin@sadaco.coop',
            'role' => UserRole::Admin->value,
            'account_status' => AccountStatus::Active->value,
        ]);

        $this->assertDatabaseCount('loan_products', 3);
        foreach (['microfinance', 'agricultural', 'relod'] as $code) {
            $this->assertDatabaseHas('loan_products', ['code' => $code, 'is_active' => true]);
        }

        $this->assertDatabaseCount('facilities', 5);
        foreach (['tiller', 'bao_bao', 'thresher', 'rice_mill', 'sun_drying_floor'] as $code) {
            $this->assertDatabaseHas('facilities', ['code' => $code, 'status' => 'available']);
        }

        $this->assertDatabaseCount('livelihood_reward_criteria', 1);
        $this->assertSame(200.00, (float) SystemSetting::getValue('membership_fee'));

        $this->assertDatabaseCount('loan_applications', 0);
        $this->assertDatabaseCount('loans', 0);
        $this->assertDatabaseCount('facility_bookings', 0);
        $this->assertDatabaseCount('passbook_transactions', 0);
    }

    public function test_core_domain_relationships_and_enum_casts_work_end_to_end(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', UserRole::Admin->value)->firstOrFail();
        $member = User::factory()->member()->create();
        $operator = User::factory()->machineOperator()->create();

        $profile = MemberProfile::query()->create([
            'user_id' => $member->id,
            'member_code' => 'SADACO-2026-0001',
            'land_tenure' => 'owned',
            'farm_size_ha' => 2.50,
            'monthly_income' => 25000.00,
            'share_capital_balance' => 3000.00,
            'cbu_balance' => 8000.00,
            'savings_balance' => 4500.00,
            'current_loan_cycle' => 1,
            'current_loan_limit' => 24000.00,
            'joined_at' => now()->subMonths(14),
        ]);

        $membershipApp = MembershipApplication::query()->create([
            'user_id' => $member->id,
            'application_no' => 'MEM-2026-0001',
            'status' => MembershipApplicationStatus::Approved,
            'membership_fee_paid' => 200.00,
            'initial_share_capital_paid' => 1000.00,
            'or_number' => 'OR-1001',
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);

        MembershipDocument::query()->create([
            'membership_application_id' => $membershipApp->id,
            'document_type' => 'valid_government_id',
            'file_path' => 'membership/1/id.pdf',
            'original_name' => 'id.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
        ]);

        $pmes = PmesSchedule::query()->create([
            'title' => 'December 2026 PMES Batch 1',
            'scheduled_at' => now()->addDays(3),
            'venue' => 'SADACO Main Office, Digos City',
            'created_by' => $admin->id,
        ]);

        PmesAttendance::query()->create([
            'pmes_schedule_id' => $pmes->id,
            'membership_application_id' => $membershipApp->id,
            'user_id' => $member->id,
            'attendance_status' => 'present',
            'recorded_by' => $admin->id,
            'recorded_at' => now(),
        ]);

        $pledge = AnnualSharePledge::query()->create([
            'user_id' => $member->id,
            'pledge_year' => 2026,
            'pledged_amount' => 2000.00,
            'paid_amount' => 2000.00,
            'status' => 'fully_paid',
            'completed_at' => now(),
        ]);

        ShareCertificate::query()->create([
            'annual_share_pledge_id' => $pledge->id,
            'user_id' => $member->id,
            'certificate_number' => 'SC-2026-0001',
            'shares_count' => 20,
            'par_value' => 100.00,
            'total_amount' => 2000.00,
            'issued_by' => $admin->id,
            'issued_at' => now(),
        ]);

        PassbookTransaction::query()->create([
            'user_id' => $member->id,
            'account_type' => 'cbu',
            'transaction_type' => 'deposit',
            'amount' => 1000.00,
            'balance_after' => 8000.00,
            'reference_no' => 'OR-2001',
            'recorded_by' => $admin->id,
            'transacted_at' => now(),
        ]);

        $product = LoanProduct::query()->where('code', 'agricultural')->firstOrFail();

        $loanApp = LoanApplication::query()->create([
            'application_no' => 'LNAPP-2026-0001',
            'user_id' => $member->id,
            'loan_product_id' => $product->id,
            'requested_amount' => 20000.00,
            'term_months' => 6,
            'loan_purpose' => 'Rice farm inputs',
            'has_outside_loans' => true,
            'collateral_declared' => false,
            'status' => LoanApplicationStatus::Assessed,
        ]);

        LoanDocument::query()->create([
            'loan_application_id' => $loanApp->id,
            'document_type' => 'valid_id',
            'file_path' => 'loans/1/valid_id.jpg',
            'original_name' => 'valid_id.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 2048,
        ]);

        OutsideLoan::query()->create([
            'loan_application_id' => $loanApp->id,
            'institution_name' => 'Local Rural Bank',
            'loan_type' => 'Crop Loan',
            'original_amount' => 10000.00,
            'remaining_balance' => 4000.00,
            'monthly_amortization' => 1200.00,
        ]);

        LoanCommitment::query()->create([
            'loan_application_id' => $loanApp->id,
            'file_path' => 'loans/1/commitment.pdf',
            'original_name' => 'commitment.pdf',
            'mime_type' => 'application/pdf',
            'signed_date' => now()->toDateString(),
        ]);

        $modelRun = MlModelRun::query()->create([
            'model_version' => 'xgb-dev-v1',
            'dataset_source' => 'synthetic_dev',
            'training_samples' => 400,
            'test_samples' => 100,
            'smote_applied' => true,
            'xgboost_metrics_json' => ['accuracy' => 0.88, 'f1' => 0.85, 'roc_auc' => 0.91],
            'logistic_regression_metrics_json' => ['accuracy' => 0.79, 'f1' => 0.74, 'roc_auc' => 0.82],
            'global_shap_json' => [['feature' => 'cbu_balance', 'importance' => 0.34]],
            'feature_schema_json' => ['cbu_balance', 'savings_balance', 'monthly_income'],
            'is_active' => true,
            'trained_at' => now(),
        ]);

        $assessment = LoanRiskAssessment::query()->create([
            'loan_application_id' => $loanApp->id,
            'ml_model_run_id' => $modelRun->id,
            'input_features_json' => ['cbu_balance' => 8000, 'loan_cycle' => 1],
            'default_probability' => 0.185000,
            'risk_level' => RiskLevel::Low,
            'recommended_loan_limit' => 25000.00,
            'shap_base_value' => 0.250000,
            'shap_values_json' => [['feature' => 'cbu_balance', 'shap_value' => -0.09]],
            'requested_by' => $admin->id,
            'assessed_at' => now(),
        ]);

        $loan = Loan::query()->create([
            'loan_no' => 'LN-2026-0001',
            'loan_application_id' => $loanApp->id,
            'user_id' => $member->id,
            'loan_product_id' => $product->id,
            'principal_amount' => 20000.00,
            'interest_rate' => 1.5000,
            'term_months' => 6,
            'total_interest' => 1800.00,
            'total_deductions' => 1600.00,
            'net_proceeds' => 18400.00,
            'total_payable' => 21800.00,
            'outstanding_balance' => 21800.00,
            'loan_cycle_number' => 2,
            'status' => LoanStatus::Active,
            'disbursed_at' => now(),
            'disbursed_by' => $admin->id,
            'maturity_date' => now()->addMonths(6)->toDateString(),
        ]);

        LoanDeduction::query()->create([
            'loan_id' => $loan->id,
            'deduction_type' => 'processing_fee',
            'label' => 'Processing Fee (2%)',
            'rate_applied' => 2.0000,
            'amount' => 400.00,
        ]);

        $schedule = LoanRepaymentSchedule::query()->create([
            'loan_id' => $loan->id,
            'installment_no' => 1,
            'due_date' => now()->addMonth()->toDateString(),
            'principal_due' => 3333.33,
            'interest_due' => 300.00,
            'total_due' => 3633.33,
            'status' => 'upcoming',
        ]);

        LoanRepayment::query()->create([
            'loan_id' => $loan->id,
            'schedule_id' => $schedule->id,
            'payment_date' => now()->toDateString(),
            'amount_paid' => 3633.33,
            'principal_paid' => 3333.33,
            'interest_paid' => 300.00,
            'or_number' => 'OR-3001',
            'recorded_by' => $admin->id,
        ]);

        LoanPenalty::query()->create([
            'loan_id' => $loan->id,
            'schedule_id' => $schedule->id,
            'days_overdue' => 10,
            'penalty_amount' => 72.67,
            'applied_by' => $admin->id,
            'applied_at' => now(),
        ]);

        DemandLetter::query()->create([
            'loan_id' => $loan->id,
            'letter_level' => '1st',
            'reference_no' => 'DL-2026-0001',
            'overdue_amount' => 3706.00,
            'generated_by' => $admin->id,
            'generated_at' => now(),
        ]);

        $tiller = Facility::query()->where('code', 'tiller')->firstOrFail();

        $booking = FacilityBooking::query()->create([
            'booking_no' => 'FAC-2026-0001',
            'facility_id' => $tiller->id,
            'user_id' => $member->id,
            'booker_type' => UserRole::Member->value,
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'operating_location' => 'Brgy. San Agustin, Digos City',
            'estimated_quantity' => 2.00,
            'rate_applied' => $tiller->member_rate,
            'computed_fee' => 5000.00,
            'status' => FacilityBookingStatus::Assigned,
            'payment_status' => 'paid',
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);

        FacilityPayment::query()->create([
            'facility_booking_id' => $booking->id,
            'amount' => 5000.00,
            'or_number' => 'OR-4001',
            'payment_date' => now()->toDateString(),
            'recorded_by' => $admin->id,
        ]);

        $jobOrder = OperatorJobOrder::query()->create([
            'facility_booking_id' => $booking->id,
            'operator_id' => $operator->id,
            'facility_id' => $tiller->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'status' => JobOrderStatus::Completed,
            'completed_at' => now(),
        ]);

        JobWorkOutput::query()->create([
            'operator_job_order_id' => $jobOrder->id,
            'output_metric' => 'hectares_tilled',
            'quantity' => 2.00,
            'recorded_by' => $operator->id,
            'recorded_at' => now(),
        ]);

        MaintenanceReport::query()->create([
            'facility_id' => $tiller->id,
            'operator_id' => $operator->id,
            'severity' => 'medium',
            'description' => 'Blade belt tension check needed',
            'reported_at' => now(),
        ]);

        $criteria = LivelihoodRewardCriteria::query()->firstOrFail();

        $rewardRun = LivelihoodRewardRun::query()->create([
            'period_label' => '2026-Q4',
            'criteria_id' => $criteria->id,
            'criteria_snapshot_json' => $criteria->criteria_json,
            'total_evaluated' => 1,
            'total_qualified' => 1,
            'run_by' => $admin->id,
            'run_at' => now(),
        ]);

        $candidate = LivelihoodRewardCandidate::query()->create([
            'livelihood_reward_run_id' => $rewardRun->id,
            'user_id' => $member->id,
            'is_eligible' => true,
            'score' => 95.00,
            'criteria_evaluation_json' => ['min_cbu_balance' => true],
            'review_status' => LivelihoodReviewStatus::Identified,
        ]);

        AuditLog::query()->create([
            'user_id' => $admin->id,
            'action' => 'loan.approved',
            'auditable_type' => LoanApplication::class,
            'auditable_id' => $loanApp->id,
            'new_values' => ['approved_amount' => 20000.00],
        ]);

        $this->assertSame($profile->id, $member->memberProfile->id);
        $this->assertSame(RiskLevel::Low, $loanApp->latestRiskAssessment->risk_level);
        $this->assertSame($assessment->id, $loanApp->latestRiskAssessment->id);
        $this->assertCount(1, $loan->deductions);
        $this->assertCount(1, $loan->repaymentSchedules);
        $this->assertCount(1, $loan->repayments);
        $this->assertCount(1, $loan->penalties);
        $this->assertCount(1, $loan->demandLetters);
        $this->assertSame($pledge->shareCertificate->certificate_number, 'SC-2026-0001');
        $this->assertSame(JobOrderStatus::Completed, $booking->jobOrder->status);
        $this->assertCount(1, $jobOrder->workOutputs);
        $this->assertSame(LivelihoodReviewStatus::Identified, $candidate->review_status);
        $this->assertTrue($member->role->canAccessMobile());
        $this->assertFalse($admin->role->canAccessMobile());
    }

    public function test_api_v1_health_endpoint_returns_ok(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertOk()->assertJson([
            'status' => 'ok',
            'service' => 'sadaco-api',
            'version' => 'v1',
        ]);
    }
}
