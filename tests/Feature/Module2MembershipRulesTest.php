<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\LoanStatus;
use App\Enums\MembershipApplicationStatus;
use App\Enums\UserRole;
use App\Models\BoardResolution;
use App\Models\Loan;
use App\Models\LoanApplication;
use App\Models\LoanProduct;
use App\Models\MemberProfile;
use App\Models\PersonalDataSheet;
use App\Models\User;
use App\Services\MembershipRuleService;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\LoanProductSeeder;
use Database\Seeders\PolicySettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Module2MembershipRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PolicySettingsSeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);
    }

    public function test_hard_eligibility_rules_reject_non_filipino_minor_and_non_davao_del_sur_residents(): void
    {
        $service = app(MembershipRuleService::class);
        $applicant = User::factory()->create([
            'role' => UserRole::NonMember,
            'account_status' => AccountStatus::Active,
        ]);

        try {
            $service->submitApplication($applicant, [
                'first_name' => 'Alex',
                'last_name' => 'Rivera',
                'present_address' => 'Cebu City',
                'province' => 'Cebu',
                'birth_date' => now()->subYears(16)->toDateString(),
                'citizenship' => 'Foreign',
                'has_capacity_to_contract' => false,
            ], 200.00, 4, 'OR-1001');
            $this->fail('Expected ValidationException for ineligible applicant.');
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('citizenship', $errors);
            $this->assertArrayHasKey('birth_date', $errors);
            $this->assertArrayHasKey('has_capacity_to_contract', $errors);
            $this->assertArrayHasKey('province', $errors);
        }
    }

    public function test_pds_encrypts_tin_and_rsbsa_and_rejection_refunds_200_peso_fee(): void
    {
        $service = app(MembershipRuleService::class);
        $applicant = User::factory()->create([
            'role' => UserRole::NonMember,
            'account_status' => AccountStatus::Active,
        ]);
        $chair = User::factory()->create([
            'role' => UserRole::Admin,
            'account_status' => AccountStatus::Active,
        ]);

        $app = $service->submitApplication($applicant, [
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'present_address' => 'Purok 5, San Agustin',
            'province' => 'Davao del Sur',
            'birth_date' => '1992-05-10',
            'citizenship' => 'Filipino',
            'has_capacity_to_contract' => true,
            'rsbsa_no' => '11-24-03-001-000123',
            'tin' => '123-456-789-000',
            'gov_id_type' => 'PhilSys',
            'gov_id_number' => 'PSN-9988-7766',
        ], 200.00, 4, 'OR-2001', [
            ['full_name' => 'Lito Santos', 'age' => 10, 'relationship' => 'Son'],
        ]);

        // Verify RA 10173 encryption at rest
        $rawPds = DB::table('personal_data_sheets')->where('user_id', $applicant->id)->first();
        $this->assertNotSame('123-456-789-000', $rawPds->tin);
        $this->assertNotSame('11-24-03-001-000123', $rawPds->rsbsa_no);

        $pds = PersonalDataSheet::query()->where('user_id', $applicant->id)->firstOrFail();
        $this->assertSame('123-456-789-000', $pds->tin);
        $this->assertSame('11-24-03-001-000123', $pds->rsbsa_no);
        $this->assertCount(1, $pds->dependents);

        // Reject by Board Resolution -> ₱200 fee refunded + appealable within 30 days
        $res = BoardResolution::query()->create([
            'resolution_no' => 'BR-2026-015',
            'series_year' => 2026,
            'meeting_date' => now()->toDateString(),
            'resolution_type' => 'membership',
            'subject' => 'Membership rejection',
        ]);

        $rejected = $service->rejectByBoard($app, $res, 'Incomplete verification', $chair, 'OR-REF-2001');
        $this->assertSame(MembershipApplicationStatus::Rejected, $rejected->status);
        $this->assertNotNull($rejected->membership_fee_refunded_at);

        $appealed = $service->fileAppeal($rejected, $applicant);
        $this->assertSame(MembershipApplicationStatus::Appealed, $appealed->status);
        $this->assertNotNull($appealed->appeal_due_at);
    }

    /**
     * Acceptance Test #7: A delinquent member's voting flag turns off.
     */
    public function test_acceptance_7_delinquent_members_voting_flag_turns_off(): void
    {
        $this->seed(LoanProductSeeder::class);

        $member = User::factory()->create([
            'role' => UserRole::Member,
            'account_status' => AccountStatus::Active,
        ]);

        MemberProfile::query()->create([
            'user_id' => $member->id,
            'member_code' => 'SAD-2026-0007',
            'share_capital_balance' => 2000.00,
            'joined_at' => now()->subYear(),
            'continuing_education_completed_at' => now()->subMonths(2),
            'patronage_compliant' => true,
            'voting_suspended_by_board' => false,
        ]);

        $service = app(MembershipRuleService::class);

        // Clean member IS entitled to vote
        $cleanStatus = $service->evaluateGoodStanding($member);
        $this->assertTrue($cleanStatus['entitled_to_vote']);
        $this->assertTrue($cleanStatus['in_good_standing']);

        // Create an overdue/delinquent loan for the member
        $product = LoanProduct::query()->where('code', 'microfinance')->firstOrFail();
        $loanApp = LoanApplication::query()->create([
            'application_no' => 'LA-2026-0007',
            'user_id' => $member->id,
            'loan_product_id' => $product->id,
            'requested_amount' => 2000.00,
            'term_months' => 6,
            'loan_purpose' => 'Small enterprise',
            'status' => 'approved',
            'approved_amount' => 2000.00,
        ]);

        Loan::query()->create([
            'loan_no' => 'LN-2026-0007',
            'loan_application_id' => $loanApp->id,
            'user_id' => $member->id,
            'loan_product_id' => $product->id,
            'principal_amount' => 2000.00,
            'interest_rate' => 3.00,
            'term_months' => 6,
            'outstanding_balance' => 1500.00,
            'status' => LoanStatus::Overdue,
        ]);

        // Delinquent member's voting flag MUST turn OFF
        $delinquentStatus = $service->evaluateGoodStanding($member);
        $this->assertFalse($delinquentStatus['entitled_to_vote']);
        $this->assertFalse($delinquentStatus['checks']['not_delinquent']);
    }

    public function test_termination_blocks_refund_when_it_would_cause_cooperative_insolvency(): void
    {
        $service = app(MembershipRuleService::class);
        $admin = User::factory()->create(['role' => UserRole::Admin, 'account_status' => AccountStatus::Active]);
        $member = User::factory()->create(['role' => UserRole::Member, 'account_status' => AccountStatus::Active]);

        MemberProfile::query()->create([
            'user_id' => $member->id,
            'member_code' => 'SAD-2026-0099',
            'share_capital_balance' => 50000.00,
            'savings_balance' => 10000.00,
            'joined_at' => now()->subYears(3),
        ]);

        // Voluntary termination with <60 days notice must be rejected
        try {
            $service->requestTermination($member, 'voluntary', [
                'notice_date' => now()->toDateString(),
                'effective_date' => now()->addDays(15)->toDateString(),
            ], $admin);
            $this->fail('Expected ValidationException for < 60 days voluntary notice.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('effective_date', $e->errors());
        }

        // Valid 60-day voluntary termination
        $termination = $service->requestTermination($member, 'voluntary', [
            'notice_date' => now()->toDateString(),
            'effective_date' => now()->addDays(65)->toDateString(),
        ], $admin);

        // Solvency guard: assets 100,000 - refund 60,000 = 40,000 < liabilities 80,000 => BLOCKED
        try {
            $service->processTerminationRefund($termination, 100000.00, 80000.00, $admin);
            $this->fail('Expected ValidationException for insolvency guard.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('solvency', $e->errors());
        }

        $this->assertSame('refund_deferred_insolvency', $termination->fresh()->status);
        $this->assertFalse($termination->fresh()->solvency_check_passed);
    }
}
