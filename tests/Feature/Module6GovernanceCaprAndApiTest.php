<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\MemberProfile;
use App\Models\User;
use App\Services\GovernanceService;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\LoanProductSeeder;
use Database\Seeders\PolicySettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Module6GovernanceCaprAndApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PolicySettingsSeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);
        $this->seed(LoanProductSeeder::class);
    }

    public function test_ga_quorum_notice_director_eligibility_and_capr_compliance_pack(): void
    {
        $governance = app(GovernanceService::class);
        $secretary = User::factory()->create(['role' => UserRole::Admin, 'account_status' => AccountStatus::Active]);

        $eligibleMembers = [];
        for ($i = 1; $i <= 4; $i++) {
            $m = User::factory()->create(['role' => UserRole::Member, 'account_status' => AccountStatus::Active]);
            MemberProfile::query()->create([
                'user_id' => $m->id,
                'member_code' => "SAD-GA-00{$i}",
                'share_capital_balance' => 2000.00,
                'joined_at' => $i === 1 ? now()->subYears(3) : now()->subMonths(6),
                'membership_approved_at' => $i === 1 ? now()->subYears(3) : now()->subMonths(6),
                'continuing_education_completed_at' => now()->subMonth(),
                'patronage_compliant' => true,
            ]);
            $eligibleMembers[] = $m;
        }

        // Director eligibility: 3-year member passes, 6-month member fails 2-year rule
        $this->assertTrue($governance->evaluateDirectorEligibility($eligibleMembers[0])['eligible']);
        $this->assertFalse($governance->evaluateDirectorEligibility($eligibleMembers[1])['eligible']);

        // GA notice < 7 days rejected
        try {
            $governance->recordGeneralAssembly('Annual GA 2026', now()->addDays(3), now(), 2, $secretary);
            $this->fail('Expected ValidationException for GA notice < 7 days.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('notice_sent_at', $e->errors());
        }

        // 4 eligible voters -> 25% quorum = 1 attendee; 2 attendees => quorum met
        $ga = $governance->recordGeneralAssembly('Annual GA 2026', now()->addDays(10), now(), 2, $secretary);
        $this->assertTrue($ga->quorum_met);
        $this->assertSame(4, $ga->eligible_voters_count);

        // CAPR pack endpoint works for Admin & Super Admin
        $this->actingAs($secretary)
            ->getJson(route('admin.compliance-pack', ['fiscal_year' => 2026]))
            ->assertOk()
            ->assertJsonPath('organization.cda_reg_no', '9520-11018448')
            ->assertJsonPath('membership_summary.certified_voting_eligible_members', 4);
    }

    public function test_api_v1_uses_shared_business_rule_service_layer_for_standing_and_loan_preview(): void
    {
        $member = User::factory()->create(['role' => UserRole::Member, 'account_status' => AccountStatus::Active]);
        MemberProfile::query()->create([
            'user_id' => $member->id,
            'member_code' => 'SAD-API-01',
            'share_capital_balance' => 25000.00,
            'savings_balance' => 15000.00,
            'joined_at' => now()->subYear(),
            'continuing_education_completed_at' => now()->subMonth(),
            'patronage_compliant' => true,
        ]);

        Sanctum::actingAs($member);

        $this->getJson('/api/v1/member/standing')
            ->assertOk()
            ->assertJsonPath('good_standing.entitled_to_vote', true);

        // RELOD ₱40,000 share+savings -> ₱34,000 ceiling enforced via API using identical service layer
        $this->postJson('/api/v1/member/loan-preview', [
            'loan_product_code' => 'relod',
            'requested_amount' => 50000.00,
            'term_months' => 12,
        ])
            ->assertOk()
            ->assertJsonPath('ceiling.ceiling', 34000)
            ->assertJsonPath('clamping.capped_amount', 34000);
    }
}
