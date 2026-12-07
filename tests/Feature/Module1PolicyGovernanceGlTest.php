<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\GovernanceRoleFlag;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\CommitteeAssignment;
use App\Models\User;
use App\Services\JournalPostingService;
use App\Services\PolicyService;
use Carbon\Carbon;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PolicySettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

class Module1PolicyGovernanceGlTest extends TestCase
{
    use RefreshDatabase;

    public function test_policy_settings_resolve_by_effective_date_and_write_immutable_audit_log(): void
    {
        $this->seed(PolicySettingsSeeder::class);

        $superAdmin = User::factory()->create([
            'role' => UserRole::SuperAdmin,
            'account_status' => AccountStatus::Active,
        ]);

        $policy = app(PolicyService::class);

        $this->assertSame('Asia/Manila', config('app.timezone'));
        $this->assertSame('9520-11018448', $policy->organizationHeader()['cda_reg_no']);
        $this->assertSame(500.0, $policy->getFloat('org.share_par_value'));
        $this->assertSame(1000.0, $policy->getFloat('capital.min_annual_subscription'));

        // Schedule a future policy update effective 2027-01-01
        $policy->set(
            key: 'capital.min_annual_subscription',
            value: 1500.00,
            effectiveDate: '2027-01-01',
            group: 'capital',
            boardResolutionNo: 'BR 001-2027',
            actor: $superAdmin,
        );

        // As of 2026-06-01, old policy still applies; as of 2027-01-01, new policy applies
        $this->assertSame(1000.0, $policy->getFloat('capital.min_annual_subscription', 0.0, Carbon::parse('2026-06-01')));
        $this->assertSame(1500.0, $policy->getFloat('capital.min_annual_subscription', 0.0, Carbon::parse('2027-01-01')));

        // Audit trail recorded and immutable
        $log = AuditLog::query()->where('action', 'policy_setting.updated')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame(1000, $log->old_values['value_json']['value']);
        $this->assertSame(1500, $log->new_values['value_json']['value']);

        $this->expectException(LogicException::class);
        $log->update(['action' => 'tampered']);
    }

    public function test_governance_committee_flags_and_double_entry_journal_posting_work_and_enforce_immutability(): void
    {
        $this->seed(ChartOfAccountsSeeder::class);

        $officer = User::factory()->create([
            'role' => UserRole::Admin,
            'account_status' => AccountStatus::Active,
        ]);

        CommitteeAssignment::query()->create([
            'user_id' => $officer->id,
            'role_flag' => GovernanceRoleFlag::CreditChair,
            'term_start' => now()->subMonth()->toDateString(),
            'term_end' => now()->addMonths(11)->toDateString(),
            'is_active' => true,
        ]);

        CommitteeAssignment::query()->create([
            'user_id' => $officer->id,
            'role_flag' => GovernanceRoleFlag::AuditorReadonly,
            'term_start' => now()->subYear()->toDateString(),
            'term_end' => now()->subDay()->toDateString(), // Expired
            'is_active' => true,
        ]);

        $this->assertTrue($officer->isCreditCommitteeMember());
        $this->assertFalse($officer->isReadOnlyAuditor());

        $gl = app(JournalPostingService::class);

        // Unbalanced entry must be rejected
        try {
            $gl->post('Unbalanced test', [
                ['account_code' => '1010', 'debit' => 500.00],
                ['account_code' => '3010', 'credit' => 450.00],
            ], $officer);
            $this->fail('Expected ValidationException for unbalanced journal entry.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('lines', $e->errors());
        }

        // Balanced entry posts and reflects in daily cash position
        $entry = $gl->post('Initial paid-up share receipt', [
            ['account_code' => '1010', 'debit' => 500.00, 'memo' => 'Cash received'],
            ['account_code' => '3010', 'credit' => 500.00, 'memo' => '1 common share'],
        ], $officer, orNumber: 'OR-2026-0001');

        $cash = $gl->dailyCashPosition();
        $this->assertSame(500.0, $cash['accounts']['1010']['inflows']);
        $this->assertSame(500.0, $cash['total_cash_position']);

        // Reversal zeros out cash position while keeping append-only trail
        $reversal = $gl->reverse($entry, 'Duplicate OR entry', $officer);
        $this->assertSame($entry->id, $reversal->reverses_id);
        $this->assertSame(0.0, $gl->dailyCashPosition()['total_cash_position']);

        // Direct mutation of posted journal entry must throw LogicException
        $this->expectException(LogicException::class);
        $entry->delete();
    }
}
