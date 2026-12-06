<?php

namespace Tests\Feature;

use App\Enums\LoanApplicationStatus;
use App\Enums\RiskLevel;
use App\Enums\UserRole;
use App\Models\LoanApplication;
use App\Models\LoanProduct;
use App\Models\LoanRiskAssessment;
use App\Models\MemberProfile;
use App\Models\MlModelRun;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Phase7DssIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_run_xgboost_and_shap_assessment_and_never_auto_approves(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('role', UserRole::SuperAdmin->value)->firstOrFail();
        $admin = User::query()->where('role', UserRole::Admin->value)->firstOrFail();
        $member = User::factory()->member()->create();

        MemberProfile::query()->create([
            'user_id' => $member->id,
            'member_code' => 'SADACO-2026-0701',
            'cbu_balance' => 12000,
            'savings_balance' => 6000,
            'share_capital_balance' => 4000,
            'monthly_income' => 30000,
            'land_tenure' => 'owned',
            'farm_size_ha' => 2.5,
            'current_loan_cycle' => 1,
            'joined_at' => now()->subYear(),
        ]);

        $product = LoanProduct::query()->where('code', 'agricultural')->firstOrFail();
        $application = LoanApplication::query()->create([
            'application_no' => 'LNAPP-2026-DSS01',
            'user_id' => $member->id,
            'loan_product_id' => $product->id,
            'requested_amount' => 25000,
            'term_months' => 6,
            'loan_purpose' => 'Hybrid rice inputs',
            'verified_income' => 30000,
            'verified_liabilities' => 2000,
            'status' => LoanApplicationStatus::Verified,
        ]);

        Http::fake([
            '*/predict' => Http::response([
                'model_version' => 'xgb-dev-test-v1',
                'dataset_source' => 'synthetic_dev',
                'is_synthetic_dev' => true,
                'advisory_only' => true,
                'default_probability' => 0.145,
                'risk_level' => 'low',
                'recommended_loan_limit' => 42000.0,
                'limit_rule_breakdown' => [
                    'cbu_based_cap' => 42000.0,
                    'cycle_based_cap' => 50000.0,
                    'risk_multiplier' => 1.0,
                ],
                'shap_base_value' => -0.45,
                'shap_values' => [
                    ['feature' => 'cbu_balance', 'label' => 'Capital Build-Up (CBU)', 'raw_value' => 12000, 'shap_value' => -0.82, 'abs_shap' => 0.82, 'direction' => 'decreases_risk'],
                    ['feature' => 'requested_amount', 'label' => 'Requested Loan Amount', 'raw_value' => 25000, 'shap_value' => 0.21, 'abs_shap' => 0.21, 'direction' => 'increases_risk'],
                ],
            ], 200),
            '*/health' => Http::response(['status' => 'ok', 'model_loaded' => true, 'active_model_version' => 'xgb-dev-test-v1'], 200),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.loans.assess', $application))
            ->assertRedirect()
            ->assertSessionHas('status');

        Http::assertSent(fn (Request $req): bool => $req->hasHeader('X-Internal-API-Key') && str_ends_with($req->url(), '/predict'));

        // Hard rule: DSS NEVER auto-approves or auto-rejects
        $application->refresh();
        $this->assertSame(LoanApplicationStatus::Assessed, $application->status);
        $this->assertNull($application->approved_amount);

        $assessment = LoanRiskAssessment::query()->where('loan_application_id', $application->id)->firstOrFail();
        $this->assertSame(RiskLevel::Low, $assessment->risk_level);
        $this->assertSame(42000.0, (float) $assessment->recommended_loan_limit);

        // Admin and Super Admin both see SHAP explanation chart
        $this->actingAs($admin)
            ->get(route('admin.loans'))
            ->assertOk()
            ->assertSee('Per-Borrower SHAP Factor Contributions')
            ->assertSee('Capital Build-Up (CBU)');

        $this->actingAs($superAdmin)
            ->get(route('super-admin.dss'))
            ->assertOk()
            ->assertSee('LNAPP-2026-DSS01')
            ->assertSee('Per-Borrower SHAP Factor Contributions');
    }

    public function test_fastapi_down_is_handled_gracefully_without_crashing(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', UserRole::Admin->value)->firstOrFail();
        $member = User::factory()->member()->create();
        $product = LoanProduct::query()->where('code', 'microfinance')->firstOrFail();

        $application = LoanApplication::query()->create([
            'application_no' => 'LNAPP-2026-DOWN1',
            'user_id' => $member->id,
            'loan_product_id' => $product->id,
            'requested_amount' => 10000,
            'term_months' => 6,
            'loan_purpose' => 'Retail store capital',
            'status' => LoanApplicationStatus::Verified,
        ]);

        Http::fake([
            '*/predict' => fn () => throw new ConnectionException('Connection refused'),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.loans.assess', $application))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('loan_risk_assessments', 0);
        $this->assertSame(LoanApplicationStatus::Verified, $application->fresh()->status);
    }

    public function test_super_admin_can_download_csv_template_and_retrain_from_csv_and_dev_mode(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('role', UserRole::SuperAdmin->value)->firstOrFail();
        $admin = User::query()->where('role', UserRole::Admin->value)->firstOrFail();
        $member = User::factory()->member()->create();

        // RBAC: Admin & Member cannot trigger Super Admin model retraining
        $this->actingAs($admin)->post(route('super-admin.dss.retrain-dev'))->assertForbidden();
        $this->actingAs($member)->post(route('super-admin.dss.retrain-dev'))->assertForbidden();

        // Template CSV download
        $this->actingAs($superAdmin)
            ->get(route('super-admin.dss.csv-template'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        Http::fake([
            '*/retrain' => Http::response([
                'model_version' => 'xgb-sadaco-20261203184500',
                'dataset_source' => 'sadaco_historical',
                'is_synthetic_dev' => false,
                'training_samples' => 32,
                'test_samples' => 8,
                'smote_applied' => true,
                'xgboost_metrics' => ['accuracy' => 0.90, 'precision' => 0.88, 'recall' => 0.85, 'f1' => 0.86, 'roc_auc' => 0.93],
                'logistic_regression_metrics' => ['accuracy' => 0.81, 'precision' => 0.75, 'recall' => 0.78, 'f1' => 0.76, 'roc_auc' => 0.84],
                'global_shap' => [['feature' => 'cbu_balance', 'label' => 'Capital Build-Up (CBU)', 'mean_abs_shap' => 0.91]],
                'feature_schema' => ['cbu_balance', 'monthly_income'],
                'artifact_path' => 'artifacts/xgb-sadaco-20261203184500.joblib',
                'trained_at' => now()->toIso8601String(),
            ], 200),
            '*/health' => Http::response(['status' => 'ok', 'model_loaded' => true, 'active_model_version' => 'xgb-sadaco-20261203184500'], 200),
        ]);

        $csvLines = ['cbu_balance,monthly_income,requested_amount,term_months,land_tenure,loan_type,defaulted'];
        for ($i = 0; $i < 40; $i++) {
            $def = $i % 4 === 0 ? 1 : 0;
            $csvLines[] = ($def ? '2000,10000,30000,12,tenant,microfinance,1' : '12000,30000,15000,6,owned,agricultural,0');
        }
        $csvFile = UploadedFile::fake()->createWithContent('sadaco_history.csv', implode("\n", $csvLines));

        $this->actingAs($superAdmin)
            ->post(route('super-admin.dss.retrain-csv'), ['dataset_csv' => $csvFile])
            ->assertRedirect()
            ->assertSessionHas('status');

        $run = MlModelRun::query()->where('model_version', 'xgb-sadaco-20261203184500')->firstOrFail();
        $this->assertTrue($run->is_active);
        $this->assertSame('sadaco_historical', $run->dataset_source);

        $this->actingAs($superAdmin)
            ->get(route('super-admin.dss'))
            ->assertOk()
            ->assertSee('xgb-sadaco-20261203184500')
            ->assertSee('0.9300')
            ->assertSee('Global SHAP Feature Importance Ranking');
    }
}
