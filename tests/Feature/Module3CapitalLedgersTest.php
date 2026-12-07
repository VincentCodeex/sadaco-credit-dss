<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\GovernanceRoleFlag;
use App\Enums\UserRole;
use App\Models\BoardResolution;
use App\Models\CommitteeAssignment;
use App\Models\MemberProfile;
use App\Models\User;
use App\Services\CapitalLedgerService;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PolicySettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

class Module3CapitalLedgersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PolicySettingsSeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);
    }

    /**
     * Acceptance Test #1: A subscription of 3 shares is rejected.
     */
    public function test_acceptance_1_subscription_of_3_shares_is_rejected(): void
    {
        $service = app(CapitalLedgerService::class);
        $member = User::factory()->create(['role' => UserRole::Member, 'account_status' => AccountStatus::Active]);

        $this->expectException(ValidationException::class);
        $service->createSubscription($member, sharesSubscribed: 3, isInitial: true);
    }

    /**
     * Acceptance Test #2: A certificate for a partially paid subscription is blocked.
     */
    public function test_acceptance_2_certificate_for_partially_paid_subscription_is_blocked(): void
    {
        $service = app(CapitalLedgerService::class);
        $member = User::factory()->create(['role' => UserRole::Member, 'account_status' => AccountStatus::Active]);
        $chair = User::factory()->create(['role' => UserRole::Admin, 'account_status' => AccountStatus::Active]);
        $secretary = User::factory()->create(['role' => UserRole::Admin, 'account_status' => AccountStatus::Active]);

        MemberProfile::query()->create([
            'user_id' => $member->id,
            'member_code' => 'SAD-2026-0002',
        ]);

        // 4 shares @ ₱500 = ₱2,000 total
        $subscription = $service->createSubscription($member, sharesSubscribed: 4, isInitial: true);

        // Pay only 1 share (₱500 = 25%) -> partially paid
        $service->recordSharePayment($subscription, 500.00, 'OR-3001', $secretary);

        try {
            $service->issueShareCertificate($subscription->fresh(), $chair, $secretary);
            $this->fail('Expected ValidationException when issuing certificate for partially paid subscription.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('share_subscription_id', $e->errors());
        }

        // Pay remaining ₱1,500 -> 100% fully paid -> certificate issuance succeeds!
        $service->recordSharePayment($subscription->fresh(), 1500.00, 'OR-3002', $secretary);
        $cert = $service->issueShareCertificate($subscription->fresh(), $chair, $secretary);

        $this->assertSame('active', $cert->status);
        $this->assertSame(4, $cert->shares_count);
        $this->assertSame('2000.00', $cert->total_amount);
    }

    /**
     * Acceptance Test #4: A share transfer after only 6 months is rejected.
     */
    public function test_acceptance_4_share_transfer_after_6_months_is_rejected_and_after_1_year_succeeds(): void
    {
        $service = app(CapitalLedgerService::class);
        $holder = User::factory()->create(['role' => UserRole::Member, 'account_status' => AccountStatus::Active]);
        $transferee = User::factory()->create(['role' => UserRole::Member, 'account_status' => AccountStatus::Active]);
        $chair = User::factory()->create(['role' => UserRole::Admin, 'account_status' => AccountStatus::Active]);
        $secretary = User::factory()->create(['role' => UserRole::Admin, 'account_status' => AccountStatus::Active]);

        MemberProfile::query()->create(['user_id' => $holder->id, 'member_code' => 'SAD-2026-0041']);
        MemberProfile::query()->create(['user_id' => $transferee->id, 'member_code' => 'SAD-2026-0042']);

        $subscription = $service->createSubscription($holder, sharesSubscribed: 4, isInitial: true);
        $service->recordSharePayment($subscription, 2000.00, 'OR-4001', $secretary);

        $issuedAt = now()->subMonths(6);
        $certificate = $service->issueShareCertificate($subscription->fresh(), $chair, $secretary, $secretary, $issuedAt);

        $resolution = BoardResolution::query()->create([
            'resolution_no' => 'BR-2026-044',
            'series_year' => 2026,
            'meeting_date' => now()->toDateString(),
            'resolution_type' => 'share_transfer',
            'subject' => 'Approve share transfer',
        ]);

        // Transfer after only 6 months MUST be rejected
        try {
            $service->transferShareCertificate($certificate, $transferee, false, $resolution, $chair, $secretary, $secretary, now());
            $this->fail('Expected ValidationException for share transfer after only 6 months.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('share_certificate_id', $e->errors());
        }

        // Transfer at 1 year + 1 day succeeds, surrenders old cert, and issues new cert
        $transfer = $service->transferShareCertificate(
            $certificate->fresh(),
            $transferee,
            false,
            $resolution,
            $chair,
            $secretary,
            $secretary,
            $issuedAt->copy()->addYear()->addDay()
        );

        $this->assertSame('completed', $transfer->status);
        $this->assertSame('surrendered', $certificate->fresh()->status);
        $this->assertNotNull($transfer->new_certificate_id);
        $this->assertSame($transferee->id, $transfer->newCertificate->user_id);
    }

    public function test_ten_percent_ownership_cap_cbu_shortfall_and_append_only_ledgers(): void
    {
        $service = app(CapitalLedgerService::class);
        $memberA = User::factory()->create(['role' => UserRole::Member, 'account_status' => AccountStatus::Active]);
        $memberB = User::factory()->create(['role' => UserRole::Member, 'account_status' => AccountStatus::Active]);
        $creditOfficer = User::factory()->create(['role' => UserRole::Admin, 'account_status' => AccountStatus::Active]);

        MemberProfile::query()->create(['user_id' => $memberA->id, 'member_code' => 'SAD-2026-0101', 'is_legacy_cap_exempt' => true]);
        MemberProfile::query()->create(['user_id' => $memberB->id, 'member_code' => 'SAD-2026-0102', 'is_legacy_cap_exempt' => false]);

        // Legacy founder holds 100 shares (exempt)
        $service->createSubscription($memberA, 100, isInitial: true);

        // Non-exempt member trying to subscribe 20 shares (20 / 120 = 16.67% > 10%) is rejected
        try {
            $service->createSubscription($memberB, 20, isInitial: true);
            $this->fail('Expected ValidationException for exceeding 10% share capital cap.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('shares_subscribed', $e->errors());
        }

        // CBU shortfall check: posted ₱600 out of ₱1,000 + 50% of ₱400 (= ₱1,200) => shortfall ₱600
        $cbuEntry = $service->postCbuEntry($memberB, 600.00, 'cash_contribution', 2026, 'OR-CBU-1', actor: $creditOfficer);
        $cbuStatus = $service->evaluateAnnualCbuStatus($memberB, 2026, annualIscAndPatronage: 400.00);
        $this->assertTrue($cbuStatus['has_shortfall']);
        $this->assertSame(1200.0, $cbuStatus['required_annual_cbu']);
        $this->assertSame(600.0, $cbuStatus['shortfall_amount']);

        // Savings withdrawal requires active Credit Committee approval
        $service->postSavingsEntry($memberB, 1000.00, 'deposit', 'OR-SAV-1', actor: $creditOfficer);

        try {
            $service->postSavingsEntry($memberB, 300.00, 'withdrawal', 'OR-WDR-1', creditCommitteeApprover: $creditOfficer);
            $this->fail('Expected ValidationException without Credit Committee assignment.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('credit_committee_approved_by', $e->errors());
        }

        CommitteeAssignment::query()->create([
            'user_id' => $creditOfficer->id,
            'role_flag' => GovernanceRoleFlag::CreditChair,
            'term_start' => now()->subDay()->toDateString(),
            'is_active' => true,
        ]);

        $withdrawal = $service->postSavingsEntry($memberB, 300.00, 'withdrawal', 'OR-WDR-2', creditCommitteeApprover: $creditOfficer, actor: $creditOfficer);
        $this->assertSame('700.00', $withdrawal->running_balance);

        // Append-only guard: attempting to edit CBU ledger throws LogicException
        $this->expectException(LogicException::class);
        $cbuEntry->update(['amount' => 9999.00]);
    }
}
