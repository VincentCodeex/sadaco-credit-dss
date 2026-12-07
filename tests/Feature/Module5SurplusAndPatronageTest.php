<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\ShareSubscription;
use App\Models\User;
use App\Services\SurplusAllocationService;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PolicySettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Module5SurplusAndPatronageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PolicySettingsSeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);
    }

    /**
     * Acceptance Test #5: Surplus allocation totals exactly 100%.
     */
    public function test_acceptance_5_surplus_allocation_totals_exactly_100_percent(): void
    {
        $service = app(SurplusAllocationService::class);
        $admin = User::factory()->create(['role' => UserRole::Admin, 'account_status' => AccountStatus::Active]);

        // Invalid percentages summing to 95% MUST be rejected
        try {
            $service->allocateYearEndSurplus(2026, 100000.00, [
                'reserve_fund_pct' => 10.00,
                'cetf_local_pct' => 5.00,
                'cetf_federation_pct' => 5.00,
                'cdf_pct' => 3.00,
                'optional_fund_pct' => 7.00,
                'isc_and_patronage_pct' => 65.00, // 95% total!
            ], 0.50, $admin);
            $this->fail('Expected ValidationException when surplus allocation does not sum to 100%.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('percentages', $e->errors());
        }

        // Statutory bylaws allocation (10 + 5 + 5 + 3 + 7 + 70 = 100%) succeeds and balances to the centavo
        $allocation = $service->allocateYearEndSurplus(2026, 100000.00, null, 0.50, $admin);

        $this->assertSame(100.0, $allocation->totalAllocatedPercentage());
        $this->assertSame('10000.00', $allocation->reserve_fund_amount);
        $this->assertSame('5000.00', $allocation->cetf_local_amount);
        $this->assertSame('5000.00', $allocation->cetf_federation_amount);
        $this->assertSame('3000.00', $allocation->cdf_amount);
        $this->assertSame('7000.00', $allocation->optional_fund_amount);
        $this->assertSame('35000.00', $allocation->isc_amount);
        $this->assertSame('35000.00', $allocation->patronage_amount);
    }

    /**
     * Acceptance Test #6: A Non-Member's patronage accumulates and converts to membership credit within 2 years.
     */
    public function test_acceptance_6_non_member_patronage_accumulates_and_converts_to_membership_within_2_years(): void
    {
        $service = app(SurplusAllocationService::class);
        $admin = User::factory()->create(['role' => UserRole::Admin, 'account_status' => AccountStatus::Active]);
        $member = User::factory()->create(['role' => UserRole::Member, 'account_status' => AccountStatus::Active]);
        $nonMember = User::factory()->create(['role' => UserRole::NonMember, 'account_status' => AccountStatus::Active]);

        // Year 1 (2026): Patronage pool = ₱3,500; Non-Member has 40% of patronage base -> ₱1,400 held
        $alloc2026 = $service->allocateYearEndSurplus(2026, 10000.00, null, 0.50, $admin); // patronage_amount = 3500
        $service->distributePatronageRefunds($alloc2026, [
            ['user' => $member, 'patronage_base' => 6000.00],
            ['user' => $nonMember, 'patronage_base' => 4000.00],
        ], $admin, now()->setDate(2026, 12, 31));

        // After Year 1: ₱1,400 < ₱2,000 minimum (4 shares @ ₱500) -> NOT converted yet
        $checkYear1 = $service->evaluateNonMemberPatronageConversion($nonMember, true, $admin, now()->setDate(2027, 1, 15));
        $this->assertFalse($checkYear1['converted']);
        $this->assertSame(1400.0, $checkYear1['accumulated_valid_fund']);
        $this->assertSame(UserRole::NonMember, $nonMember->fresh()->role);

        // Year 2 (2027): Another ₱1,400 patronage -> accumulated = ₱2,800 >= ₱2,000 within 2-year window -> CONVERTS!
        $alloc2027 = $service->allocateYearEndSurplus(2027, 10000.00, null, 0.50, $admin);
        $service->distributePatronageRefunds($alloc2027, [
            ['user' => $member, 'patronage_base' => 6000.00],
            ['user' => $nonMember, 'patronage_base' => 4000.00],
        ], $admin, now()->setDate(2027, 12, 31));

        $checkYear2 = $service->evaluateNonMemberPatronageConversion($nonMember, true, $admin, now()->setDate(2028, 1, 15));
        $this->assertTrue($checkYear2['converted']);
        $this->assertSame(2800.0, $checkYear2['accumulated_valid_fund']);
        $this->assertSame(UserRole::Member, $nonMember->fresh()->role);
        $this->assertNotNull($checkYear2['share_subscription_id']);

        $subscription = ShareSubscription::query()->findOrFail($checkYear2['share_subscription_id']);
        $this->assertSame('fully_paid', $subscription->status);
        $this->assertSame('2800.00', $subscription->paid_amount);
    }

    public function test_expired_non_member_patronage_forfeits_to_reserve_fund_after_2_years(): void
    {
        $service = app(SurplusAllocationService::class);
        $admin = User::factory()->create(['role' => UserRole::Admin, 'account_status' => AccountStatus::Active]);
        $nonMember = User::factory()->create(['role' => UserRole::NonMember, 'account_status' => AccountStatus::Active]);

        $alloc2026 = $service->allocateYearEndSurplus(2026, 2000.00, null, 0.50, $admin); // patronage = 700
        $service->distributePatronageRefunds($alloc2026, [
            ['user' => $nonMember, 'patronage_base' => 1000.00],
        ], $admin, now()->setDate(2026, 12, 31));

        // 2 years + 1 day later: ₱700 never reached ₱2,000 -> forfeited to Reserve Fund
        $result = $service->evaluateNonMemberPatronageConversion($nonMember, true, $admin, now()->setDate(2029, 1, 2));
        $this->assertFalse($result['converted']);
        $this->assertSame(700.0, $result['forfeited_amount']);
        $this->assertSame(0.0, $result['accumulated_valid_fund']);
    }
}
