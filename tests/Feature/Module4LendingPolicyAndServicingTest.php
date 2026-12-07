<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\GovernanceRoleFlag;
use App\Enums\LoanApplicationStatus;
use App\Enums\LoanStatus;
use App\Enums\UserRole;
use App\Models\CbuLedger;
use App\Models\CommitteeAssignment;
use App\Models\Facility;
use App\Models\FacilityBooking;
use App\Models\JournalEntry;
use App\Models\Loan;
use App\Models\LoanApplication;
use App\Models\LoanProduct;
use App\Models\MemberProfile;
use App\Models\SavingsLedger;
use App\Models\User;
use App\Services\LoanCalculatorService;
use App\Services\LoanEligibilityService;
use App\Services\LoanWorkflowService;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\FacilitySeeder;
use Database\Seeders\LoanProductSeeder;
use Database\Seeders\PolicySettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Module4LendingPolicyAndServicingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PolicySettingsSeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);
        $this->seed(LoanProductSeeder::class);
    }

    /**
     * Acceptance Test #3: A Credit Committee member's loan routes to the Board.
     */
    public function test_acceptance_3_credit_committee_members_loan_routes_to_the_board(): void
    {
        $workflow = app(LoanWorkflowService::class);
        $product = LoanProduct::query()->where('code', 'microfinance')->firstOrFail();

        $creditMember = User::factory()->create(['role' => UserRole::Member, 'account_status' => AccountStatus::Active]);
        MemberProfile::query()->create(['user_id' => $creditMember->id, 'member_code' => 'SAD-CC-01']);

        CommitteeAssignment::query()->create([
            'user_id' => $creditMember->id,
            'role_flag' => GovernanceRoleFlag::CreditMember,
            'term_start' => now()->subMonth()->toDateString(),
            'is_active' => true,
        ]);

        $encoder = User::factory()->create(['role' => UserRole::Admin, 'account_status' => AccountStatus::Active]);

        $application = $workflow->submitApplication($creditMember, $product, [
            'requested_amount' => 2000.00,
            'term_months' => 6,
            'loan_purpose' => 'Micro enterprise',
        ], $encoder);

        $this->assertTrue($application->routed_to_board);
        $stepRoles = $application->approvals->pluck('role_flag')->all();
        $this->assertSame(['board_member', 'board_chair'], $stepRoles);
        $this->assertNotContains('credit_chair', $stepRoles);
    }

    /**
     * Acceptance Test #8: A first-cycle Micro Finance request of ₱5,000 is capped at ₱2,000.
     */
    public function test_acceptance_8_first_cycle_microfinance_request_of_5000_is_capped_at_2000(): void
    {
        $workflow = app(LoanWorkflowService::class);
        $product = LoanProduct::query()->where('code', 'microfinance')->firstOrFail();

        $borrower = User::factory()->create(['role' => UserRole::Member, 'account_status' => AccountStatus::Active]);
        MemberProfile::query()->create(['user_id' => $borrower->id, 'member_code' => 'SAD-MF-01']);

        $application = $workflow->submitApplication($borrower, $product, [
            'requested_amount' => 5000.00,
            'term_months' => 6,
            'loan_purpose' => 'Sari-sari store',
        ]);

        $this->assertSame(1, $application->loan_cycle_number);
        $this->assertSame('2000.00', $application->deterministic_ceiling);
        $this->assertSame('2000.00', $application->requested_amount);
    }

    /**
     * Acceptance Test #9: A ₱10,000 Micro Finance loan releases ₱9,700:
     * processing fee ₱75, insurance ₱125, savings ₱100.
     */
    public function test_acceptance_9_10000_microfinance_loan_releases_9700_with_exact_deductions(): void
    {
        $calculator = app(LoanCalculatorService::class);
        $product = LoanProduct::query()->where('code', 'microfinance')->firstOrFail();

        $calc = $calculator->calculate($product, 10000.00, 6);

        $byType = collect($calc['deductions'])->keyBy('deduction_type');
        $this->assertSame(75.0, $byType['processing_fee']['amount']);
        $this->assertSame(125.0, $byType['insurance_premium']['amount']);
        $this->assertSame(100.0, $byType['savings_deduction']['amount']);
        $this->assertFalse($byType->has('loan_retention_cbu'));
        $this->assertSame(300.0, $calc['total_deductions']);
        $this->assertSame(9700.0, $calc['net_proceeds']);
    }

    /**
     * Acceptance Test #10: A Land Owner with 2 hectares has a ₱100,000 ceiling.
     * A Tenant on the same land has ₱50,000, and a Farm Maintainer ₱25,000.
     */
    public function test_acceptance_10_agricultural_ceilings_for_2_hectares_by_tenure(): void
    {
        $eligibility = app(LoanEligibilityService::class);
        $product = LoanProduct::query()->where('code', 'agricultural')->firstOrFail();
        $member = User::factory()->create(['role' => UserRole::Member, 'account_status' => AccountStatus::Active]);

        $owner = $eligibility->computeDeterministicCeiling($member, $product, [
            'land_area_ha' => 2.0,
            'land_tenure' => 'land_owner',
        ]);
        $tenant = $eligibility->computeDeterministicCeiling($member, $product, [
            'land_area_ha' => 2.0,
            'land_tenure' => 'tenant',
        ]);
        $maintainer = $eligibility->computeDeterministicCeiling($member, $product, [
            'land_area_ha' => 2.0,
            'land_tenure' => 'farm_maintainer',
        ]);

        $this->assertSame(100000.0, $owner['ceiling']);
        $this->assertSame(50000.0, $tenant['ceiling']);
        $this->assertSame(25000.0, $maintainer['ceiling']);
    }

    /**
     * Acceptance Test #11: A ₱100,000 Agricultural loan deducts retention ₱2,000,
     * processing ₱500 and savings ₱1,000, giving ₱96,500 before any insurance premium.
     */
    public function test_acceptance_11_100000_agricultural_loan_releases_96500_with_exact_deductions(): void
    {
        $calculator = app(LoanCalculatorService::class);
        $product = LoanProduct::query()->where('code', 'agricultural')->firstOrFail();

        $calc = $calculator->calculate($product, 100000.00, 6);

        $byType = collect($calc['deductions'])->keyBy('deduction_type');
        $this->assertSame(2000.0, $byType['loan_retention_cbu']['amount']);
        $this->assertSame(500.0, $byType['processing_fee']['amount']);
        $this->assertSame(1000.0, $byType['savings_deduction']['amount']);
        $this->assertSame(3500.0, $calc['total_deductions']);
        $this->assertSame(96500.0, $calc['net_proceeds']);
    }

    /**
     * Acceptance Test #12: A RELOD member with ₱40,000 in share capital and savings has a ₱34,000 maximum.
     */
    public function test_acceptance_12_relod_member_with_40000_share_and_savings_has_34000_max(): void
    {
        $eligibility = app(LoanEligibilityService::class);
        $product = LoanProduct::query()->where('code', 'relod')->firstOrFail();
        $member = User::factory()->create(['role' => UserRole::Member, 'account_status' => AccountStatus::Active]);

        MemberProfile::query()->create([
            'user_id' => $member->id,
            'member_code' => 'SAD-RL-12',
            'share_capital_balance' => 25000.00,
            'savings_balance' => 15000.00,
        ]);

        $result = $eligibility->computeDeterministicCeiling($member, $product);
        $this->assertSame(34000.0, $result['ceiling']);
    }

    /**
     * Acceptance Test #13: A past-due borrower cannot apply for any other loan until the account is settled in full.
     */
    public function test_acceptance_13_past_due_borrower_cannot_apply_for_any_other_loan(): void
    {
        $workflow = app(LoanWorkflowService::class);
        $mfProduct = LoanProduct::query()->where('code', 'microfinance')->firstOrFail();
        $relodProduct = LoanProduct::query()->where('code', 'relod')->firstOrFail();

        $borrower = User::factory()->create(['role' => UserRole::Member, 'account_status' => AccountStatus::Active]);
        MemberProfile::query()->create([
            'user_id' => $borrower->id,
            'member_code' => 'SAD-PD-13',
            'share_capital_balance' => 30000.00,
            'savings_balance' => 10000.00,
        ]);

        $priorApp = LoanApplication::query()->create([
            'application_no' => 'LA-PRIOR-13',
            'user_id' => $borrower->id,
            'loan_product_id' => $mfProduct->id,
            'requested_amount' => 2000.00,
            'term_months' => 6,
            'loan_purpose' => 'Prior loan',
            'status' => LoanApplicationStatus::Approved,
            'approved_amount' => 2000.00,
        ]);

        Loan::query()->create([
            'loan_no' => 'LN-PRIOR-13',
            'loan_application_id' => $priorApp->id,
            'user_id' => $borrower->id,
            'loan_product_id' => $mfProduct->id,
            'principal_amount' => 2000.00,
            'interest_rate' => 3.00,
            'term_months' => 6,
            'outstanding_balance' => 1200.00,
            'status' => LoanStatus::PastDue,
        ]);

        // Applying for RELOD while Micro Finance is past due MUST be rejected
        $this->expectException(ValidationException::class);
        $workflow->submitApplication($borrower, $relodProduct, [
            'requested_amount' => 10000.00,
            'term_months' => 12,
            'loan_purpose' => 'Another loan',
        ]);
    }

    /**
     * Acceptance Test #14: A second restructuring of the same loan is rejected.
     */
    public function test_acceptance_14_second_restructuring_of_same_loan_is_rejected(): void
    {
        $workflow = app(LoanWorkflowService::class);
        $product = LoanProduct::query()->where('code', 'microfinance')->firstOrFail();

        $borrower = User::factory()->create(['role' => UserRole::Member, 'account_status' => AccountStatus::Active]);
        $approver = User::factory()->create(['role' => UserRole::Admin, 'account_status' => AccountStatus::Active]);

        $app = LoanApplication::query()->create([
            'application_no' => 'LA-RS-14',
            'user_id' => $borrower->id,
            'loan_product_id' => $product->id,
            'requested_amount' => 10000.00,
            'term_months' => 6,
            'loan_purpose' => 'Livelihood',
            'status' => LoanApplicationStatus::Approved,
            'approved_amount' => 10000.00,
        ]);

        $loan = Loan::query()->create([
            'loan_no' => 'LN-RS-14',
            'loan_application_id' => $app->id,
            'user_id' => $borrower->id,
            'loan_product_id' => $product->id,
            'principal_amount' => 10000.00,
            'interest_rate' => 3.00,
            'term_months' => 6,
            'outstanding_balance' => 6000.00,
            'status' => LoanStatus::PastDue,
        ]);

        // 1st restructuring succeeds
        $first = $workflow->restructureLoan($loan, 6, 'Typhoon crop loss', $approver, 180.00, 60.00);
        $this->assertSame(1, $first->restructuring_no);
        $this->assertSame(LoanStatus::Restructured, $loan->fresh()->status);

        // 2nd restructuring of the same loan MUST be rejected
        $this->expectException(ValidationException::class);
        $workflow->restructureLoan($loan->fresh(), 6, 'Second restructuring attempt', $approver);
    }

    /**
     * Acceptance Test #15: A lawsuit status cannot be set until the third demand letter has been generated.
     */
    public function test_acceptance_15_lawsuit_status_blocked_until_third_demand_letter_generated(): void
    {
        $workflow = app(LoanWorkflowService::class);
        $product = LoanProduct::query()->where('code', 'microfinance')->firstOrFail();

        $borrower = User::factory()->create(['role' => UserRole::Member, 'account_status' => AccountStatus::Active]);
        $officer = User::factory()->create(['role' => UserRole::Admin, 'account_status' => AccountStatus::Active]);

        $app = LoanApplication::query()->create([
            'application_no' => 'LA-DL-15',
            'user_id' => $borrower->id,
            'loan_product_id' => $product->id,
            'requested_amount' => 4000.00,
            'term_months' => 6,
            'loan_purpose' => 'Store capital',
            'status' => LoanApplicationStatus::Approved,
            'approved_amount' => 4000.00,
        ]);

        $loan = Loan::query()->create([
            'loan_no' => 'LN-DL-15',
            'loan_application_id' => $app->id,
            'user_id' => $borrower->id,
            'loan_product_id' => $product->id,
            'principal_amount' => 4000.00,
            'interest_rate' => 3.00,
            'term_months' => 6,
            'outstanding_balance' => 3500.00,
            'status' => LoanStatus::Defaulted,
        ]);

        // Generate 1st and 2nd demand letters only -> lawsuit MUST still be blocked
        $workflow->generateDemandLetter($loan, '1st', $officer);
        $workflow->generateDemandLetter($loan, '2nd', $officer);

        try {
            $workflow->escalateToLawsuit($loan->fresh(), $officer);
            $this->fail('Expected ValidationException when escalating to lawsuit without 3rd demand letter.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        // Generate 3rd demand letter -> lawsuit escalation succeeds
        $workflow->generateDemandLetter($loan, '3rd', $officer);
        $escalated = $workflow->escalateToLawsuit($loan->fresh(), $officer, 'Forwarded to legal counsel');

        $this->assertSame(LoanStatus::LegalAction, $escalated->status);
        $this->assertNotNull($escalated->legal_action_started_at);
    }

    public function test_five_step_approval_chain_separation_of_duties_override_justification_and_disbursement_ledgers(): void
    {
        $this->seed(FacilitySeeder::class);

        $workflow = app(LoanWorkflowService::class);
        $product = LoanProduct::query()->where('code', 'agricultural')->firstOrFail();

        $borrower = User::factory()->create(['role' => UserRole::Member, 'account_status' => AccountStatus::Active]);
        MemberProfile::query()->create([
            'user_id' => $borrower->id,
            'member_code' => 'SAD-AG-50',
            'farm_size_ha' => 2.0,
            'land_tenure' => 'land_owner',
        ]);

        // Satisfy Agricultural facility usage pre-condition
        $facility = Facility::query()->firstOrFail();
        FacilityBooking::query()->create([
            'booking_no' => 'FB-2026-001',
            'facility_id' => $facility->id,
            'user_id' => $borrower->id,
            'booker_type' => 'member',
            'scheduled_date' => now()->toDateString(),
            'time_slot' => '08:00-12:00',
            'operating_location' => 'Purok 5, San Agustin, Digos City',
            'estimated_quantity' => 2.0,
            'rate_applied' => 1000.00,
            'computed_fee' => 2000.00,
            'status' => 'approved',
        ]);

        $encoder = User::factory()->create(['role' => UserRole::Admin, 'account_status' => AccountStatus::Active]);

        $officers = [];
        foreach ([
            GovernanceRoleFlag::CreditChair,
            GovernanceRoleFlag::AccountOfficer,
            GovernanceRoleFlag::GeneralManager,
            GovernanceRoleFlag::AssistantTreasurer,
            GovernanceRoleFlag::BoardChair,
        ] as $flag) {
            $u = User::factory()->create(['role' => UserRole::Admin, 'account_status' => AccountStatus::Active]);
            CommitteeAssignment::query()->create([
                'user_id' => $u->id,
                'role_flag' => $flag,
                'term_start' => now()->subMonth()->toDateString(),
                'is_active' => true,
            ]);
            $officers[$flag->value] = $u;
        }

        // Also assign CreditChair flag to encoder to test Separation of Duties block
        CommitteeAssignment::query()->create([
            'user_id' => $encoder->id,
            'role_flag' => GovernanceRoleFlag::CreditChair,
            'term_start' => now()->subMonth()->toDateString(),
            'is_active' => true,
        ]);

        $application = $workflow->submitApplication($borrower, $product, [
            'requested_amount' => 100000.00,
            'term_months' => 6,
            'loan_purpose' => 'Rice production',
            'land_area_ha' => 2.0,
            'land_tenure' => 'land_owner',
            'model_recommended_amount' => 80000.00,
            'spouse_name' => 'Elena Cruz',
            'co_maker_name' => 'Pedro Cruz',
        ], $encoder);

        // Separation of Duties: encoder cannot approve step 1
        try {
            $workflow->recordApprovalStep($application, 1, $encoder, 'recommended', 80000.00);
            $this->fail('Expected separation of duties block when encoder tries to approve.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('approver_id', $e->errors());
        }

        // Mandatory override justification when overriding XGBoost 80,000 -> 100,000
        try {
            $workflow->recordApprovalStep($application, 1, $officers['credit_chair'], 'recommended', 100000.00);
            $this->fail('Expected override justification error when overriding model recommendation.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('override_justification', $e->errors());
        }

        // Complete all 5 steps cleanly with written override justification
        $workflow->recordApprovalStep($application, 1, $officers['credit_chair'], 'recommended', 100000.00, 'Verified harvest contract', 'Confirmed NIA irrigation and harvest buyer');
        $workflow->recordApprovalStep($application->fresh(), 2, $officers['account_officer'], 'recommended', 100000.00, null, 'Field inspection passed');
        $workflow->recordApprovalStep($application->fresh(), 3, $officers['general_manager'], 'recommended', 100000.00, null, 'Endorsed');
        $workflow->recordApprovalStep($application->fresh(), 4, $officers['assistant_treasurer'], 'recommended', 100000.00, null, 'Cash liquidity verified');
        $workflow->recordApprovalStep($application->fresh(), 5, $officers['board_chair'], 'approved', 100000.00, 'Approved', 'Board concurrence');

        $this->assertSame(LoanApplicationStatus::Approved, $application->fresh()->status);

        // Disburse -> verifies ₱96,500 net proceeds, CBU ₱2,000 ledger, Savings ₱1,000 ledger, and balanced GL entry
        $loan = $workflow->disburseLoan($application->fresh(), $officers['assistant_treasurer'], 'ACK-2026-0050');

        $this->assertSame('96500.00', $loan->net_proceeds);
        $this->assertSame('2000.00', (string) CbuLedger::query()->where('user_id', $borrower->id)->where('entry_type', 'loan_retention')->value('amount'));
        $this->assertSame('1000.00', (string) SavingsLedger::query()->where('user_id', $borrower->id)->where('entry_type', 'loan_savings_deduction')->value('amount'));
        $this->assertTrue(JournalEntry::query()->where('reference_type', Loan::class)->where('reference_id', $loan->id)->exists());
    }
}
