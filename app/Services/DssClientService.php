<?php

namespace App\Services;

use App\Enums\LoanApplicationStatus;
use App\Enums\LoanStatus;
use App\Enums\RiskLevel;
use App\Exceptions\DssUnavailableException;
use App\Models\Loan;
use App\Models\LoanApplication;
use App\Models\LoanRiskAssessment;
use App\Models\MlModelRun;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class DssClientService
{
    private function client(int $timeoutSeconds): PendingRequest
    {
        return Http::baseUrl((string) config('sadaco.ml_service.url', 'http://127.0.0.1:8001'))
            ->withHeaders([
                'X-Internal-API-Key' => (string) config('sadaco.ml_service.api_key', ''),
                'Accept' => 'application/json',
            ])
            ->timeout($timeoutSeconds);
    }

    /**
     * @return array{online: bool, model_loaded: bool, active_model_version: string|null, message: string}
     */
    public function health(): array
    {
        try {
            $response = Http::baseUrl((string) config('sadaco.ml_service.url', 'http://127.0.0.1:8001'))
                ->timeout(3)
                ->get('/health');

            if (! $response->successful()) {
                return [
                    'online' => false,
                    'model_loaded' => false,
                    'active_model_version' => null,
                    'message' => 'FastAPI ML service returned HTTP '.$response->status(),
                ];
            }

            $data = $response->json();

            return [
                'online' => true,
                'model_loaded' => (bool) ($data['model_loaded'] ?? false),
                'active_model_version' => $data['active_model_version'] ?? null,
                'message' => 'Connected to SADACO FastAPI ML Service.',
            ];
        } catch (Throwable) {
            return [
                'online' => false,
                'model_loaded' => false,
                'active_model_version' => null,
                'message' => 'FastAPI ML service is currently offline or unreachable.',
            ];
        }
    }

    /**
     * Build borrower feature vector from verified MySQL records + active policy config,
     * call FastAPI POST /predict, and persist LoanRiskAssessment.
     */
    public function assessLoanApplication(LoanApplication $application, User $actor): LoanRiskAssessment
    {
        $application->loadMissing([
            'user.memberProfile',
            'user.loans.repaymentSchedules',
            'loanProduct',
            'outsideLoans',
        ]);

        $borrower = $this->buildBorrowerFeatures($application);
        $policy = $this->buildPolicyPayload($application);

        try {
            $response = $this->client((int) config('sadaco.ml_service.timeout_seconds', 15))
                ->post('/predict', [
                    'borrower' => $borrower,
                    'policy' => $policy,
                ]);
        } catch (ConnectionException $e) {
            throw new DssUnavailableException(
                'Unable to connect to the XGBoost + SHAP FastAPI service. Please ensure the ML service is running on '.config('sadaco.ml_service.url').'.',
                0,
                $e
            );
        }

        if (! $response->successful()) {
            $detail = (string) ($response->json('detail') ?? 'Unexpected ML service error (HTTP '.$response->status().').');
            throw new DssUnavailableException('Lending DSS error: '.$detail);
        }

        $data = $response->json();

        return DB::transaction(function () use ($application, $actor, $borrower, $data): LoanRiskAssessment {
            $modelRun = MlModelRun::query()
                ->where('model_version', (string) ($data['model_version'] ?? ''))
                ->first();

            $assessment = LoanRiskAssessment::query()->create([
                'loan_application_id' => $application->id,
                'ml_model_run_id' => $modelRun?->id,
                'input_features_json' => $borrower,
                'default_probability' => (float) $data['default_probability'],
                'risk_level' => RiskLevel::from((string) $data['risk_level']),
                'recommended_loan_limit' => (float) $data['recommended_loan_limit'],
                'limit_rule_breakdown_json' => $data['limit_rule_breakdown'] ?? [],
                'shap_base_value' => (float) ($data['shap_base_value'] ?? 0),
                'shap_values_json' => $data['shap_values'] ?? [],
                'requested_by' => $actor->id,
                'assessed_at' => now(),
            ]);

            if (in_array($application->status, [
                LoanApplicationStatus::Submitted,
                LoanApplicationStatus::UnderVerification,
                LoanApplicationStatus::Verified,
            ], true)) {
                $application->update(['status' => LoanApplicationStatus::Assessed]);
            }

            AuditLogger::record('admin.dss.assessed', $actor, $assessment, null, [
                'application_no' => $application->application_no,
                'model_version' => $data['model_version'] ?? null,
                'risk_level' => $assessment->risk_level->value,
                'default_probability' => (float) $assessment->default_probability,
                'recommended_loan_limit' => (float) $assessment->recommended_loan_limit,
            ]);

            return $assessment;
        });
    }

    /**
     * Trigger Part A retraining on FastAPI using either real SADACO records or dev synthetic data.
     *
     * @param  list<array<string, mixed>>|null  $records
     */
    public function retrain(
        User $actor,
        string $datasetSource = 'sadaco_historical',
        ?array $records = null,
        int $syntheticSamples = 600,
    ): MlModelRun {
        $payload = $datasetSource === 'synthetic_dev'
            ? [
                'dataset_source' => 'synthetic_dev',
                'use_synthetic_dev' => true,
                'synthetic_samples' => $syntheticSamples,
            ]
            : [
                'dataset_source' => 'sadaco_historical',
                'use_synthetic_dev' => false,
                'records' => $records ?? [],
            ];

        try {
            $response = $this->client((int) config('sadaco.ml_service.retrain_timeout_seconds', 120))
                ->post('/retrain', $payload);
        } catch (ConnectionException $e) {
            throw new DssUnavailableException(
                'Unable to reach FastAPI ML service for retraining. Start sadaco-ml on '.config('sadaco.ml_service.url').' and retry.',
                0,
                $e
            );
        }

        if (! $response->successful()) {
            $detail = (string) ($response->json('detail') ?? 'Retraining failed with HTTP '.$response->status());
            throw new DssUnavailableException($detail);
        }

        $data = $response->json();

        return DB::transaction(function () use ($actor, $data): MlModelRun {
            MlModelRun::query()->where('is_active', true)->update(['is_active' => false]);

            $run = MlModelRun::query()->updateOrCreate(
                ['model_version' => (string) $data['model_version']],
                [
                    'dataset_source' => (string) $data['dataset_source'],
                    'training_samples' => (int) $data['training_samples'],
                    'test_samples' => (int) $data['test_samples'],
                    'smote_applied' => (bool) ($data['smote_applied'] ?? true),
                    'xgboost_metrics_json' => (array) ($data['xgboost_metrics'] ?? []),
                    'logistic_regression_metrics_json' => (array) ($data['logistic_regression_metrics'] ?? []),
                    'global_shap_json' => (array) ($data['global_shap'] ?? []),
                    'feature_schema_json' => (array) ($data['feature_schema'] ?? []),
                    'artifact_path' => $data['artifact_path'] ?? null,
                    'is_active' => true,
                    'trained_by' => $actor->id,
                    'trained_at' => now(),
                ]
            );

            AuditLogger::record('super_admin.dss.retrained', $actor, $run, null, [
                'model_version' => $run->model_version,
                'dataset_source' => $run->dataset_source,
                'training_samples' => $run->training_samples,
                'test_samples' => $run->test_samples,
                'xgboost_roc_auc' => $run->xgboost_metrics_json['roc_auc'] ?? null,
            ]);

            return $run;
        });
    }

    /**
     * Export completed (FullyPaid = 0, Defaulted = 1) SADACO loan records from MySQL for live retraining.
     *
     * @return list<array<string, mixed>>
     */
    public function exportCompletedLoansFromDatabase(): array
    {
        $loans = Loan::query()
            ->whereIn('status', [LoanStatus::FullyPaid->value, LoanStatus::Defaulted->value])
            ->with(['user.memberProfile', 'loanProduct', 'loanApplication.outsideLoans', 'repaymentSchedules'])
            ->get();

        $records = [];
        foreach ($loans as $loan) {
            $profile = $loan->user?->memberProfile;
            $app = $loan->loanApplication;
            $income = (float) ($app?->verified_income ?? $profile?->monthly_income ?? 0);
            $outsideBal = (float) ($app?->outsideLoans?->sum('remaining_balance') ?? 0);
            $liabilities = (float) ($app?->verified_liabilities ?? $outsideBal);
            $lateCount = $loan->repaymentSchedules->where('penalty_due', '>', 0)->count();

            $records[] = [
                'cbu_balance' => (float) ($profile?->cbu_balance ?? 0),
                'savings_balance' => (float) ($profile?->savings_balance ?? 0),
                'share_capital_balance' => (float) ($profile?->share_capital_balance ?? 0),
                'monthly_income' => $income,
                'liabilities' => $liabilities,
                'outside_loans_balance' => $outsideBal,
                'farm_size_ha' => (float) ($profile?->farm_size_ha ?? 0),
                'loan_cycle' => max(0, ((int) $loan->loan_cycle_number) - 1),
                'past_completed_loans' => max(0, ((int) $loan->loan_cycle_number) - 1),
                'past_late_payments' => $lateCount,
                'requested_amount' => (float) $loan->principal_amount,
                'term_months' => (int) $loan->term_months,
                'debt_to_income_ratio' => round($liabilities / max($income * 6.0, 1.0), 4),
                'land_tenure' => (string) ($profile?->land_tenure ?? 'owned'),
                'loan_type' => (string) ($loan->loanProduct?->code ?? 'agricultural'),
                'defaulted' => $loan->status === LoanStatus::Defaulted ? 1 : 0,
            ];
        }

        return $records;
    }

    /**
     * @return array<string, mixed>
     */
    public function buildBorrowerFeatures(LoanApplication $application): array
    {
        $profile = $application->user?->memberProfile;
        $pastLoans = $application->user?->loans ?? collect();

        $income = (float) ($application->verified_income ?? $profile?->monthly_income ?? 0);
        $outsideBalance = (float) $application->outsideLoans->sum('remaining_balance');
        $sadacoActiveBalance = (float) $pastLoans
            ->whereIn('status', [LoanStatus::Active, LoanStatus::Overdue])
            ->sum('outstanding_balance');
        $liabilities = (float) ($application->verified_liabilities ?? ($outsideBalance + $sadacoActiveBalance));

        $pastCompleted = $pastLoans->where('status', LoanStatus::FullyPaid)->count();
        $pastLatePayments = $pastLoans->sum(
            fn ($loan): int => $loan->repaymentSchedules->filter(
                fn ($s): bool => $s->status === 'overdue' || (float) $s->penalty_due > 0
            )->count()
        );

        return [
            'cbu_balance' => (float) ($profile?->cbu_balance ?? 0),
            'savings_balance' => (float) ($profile?->savings_balance ?? 0),
            'share_capital_balance' => (float) ($profile?->share_capital_balance ?? 0),
            'monthly_income' => $income,
            'liabilities' => $liabilities,
            'outside_loans_balance' => $outsideBalance,
            'farm_size_ha' => (float) ($profile?->farm_size_ha ?? 0),
            'loan_cycle' => (int) ($profile?->current_loan_cycle ?? 0),
            'past_completed_loans' => $pastCompleted,
            'past_late_payments' => $pastLatePayments,
            'requested_amount' => (float) $application->requested_amount,
            'term_months' => (int) $application->term_months,
            'debt_to_income_ratio' => round($liabilities / max($income * 6.0, 1.0), 4),
            'land_tenure' => (string) ($profile?->land_tenure ?? 'owned'),
            'loan_type' => (string) ($application->loanProduct?->code ?? 'agricultural'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPolicyPayload(LoanApplication $application): array
    {
        $product = $application->loanProduct;
        $thresholds = (array) SystemSetting::getValue('risk_probability_thresholds', [
            'low_max' => 0.30,
            'medium_max' => 0.60,
        ]);

        return [
            'min_amount' => (float) ($product?->min_amount ?? 1000),
            'max_amount' => (float) ($product?->max_amount ?? 100000),
            'cbu_multiplier' => (float) ($product?->cbu_multiplier ?? 3.0),
            'cycle_rules' => (array) ($product?->cycle_rules_json ?? ['1' => 15000, '2' => 30000, '3' => 50000, '4+' => 100000]),
            'risk_limit_multipliers' => (array) ($product?->risk_limit_multipliers_json ?? ['low' => 1.0, 'medium' => 0.75, 'high' => 0.50]),
            'risk_probability_thresholds' => $thresholds,
        ];
    }
}
