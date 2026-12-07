<?php

namespace App\Services;

use App\Enums\LoanStatus;
use App\Models\Loan;
use App\Models\LoanProduct;
use App\Models\LoanRepaymentSchedule;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class LoanEligibilityService
{
    public function __construct(
        private readonly PolicyService $policy,
    ) {}

    /**
     * [HARD] Past-due / defaulted borrower is disqualified from ANY other loan
     * until the past-due account is settled in full (principal + additional interest + penalty).
     */
    public function assertNotDisqualifiedByPastDue(User $borrower): void
    {
        $hasPastDueLoan = Loan::query()
            ->where('user_id', $borrower->id)
            ->whereIn('status', [
                LoanStatus::Overdue->value,
                LoanStatus::PastDue->value,
                LoanStatus::Defaulted->value,
                LoanStatus::LegalAction->value,
            ])
            ->exists();

        $hasOverdueSchedule = LoanRepaymentSchedule::query()
            ->whereHas('loan', fn ($q) => $q
                ->where('user_id', $borrower->id)
                ->whereNotIn('status', [LoanStatus::FullyPaid->value, LoanStatus::Closed->value]))
            ->where(function ($q): void {
                $q->where('status', 'overdue')
                    ->orWhere(function ($q2): void {
                        $q2->whereIn('status', ['upcoming', 'partial', 'pending'])
                            ->whereDate('due_date', '<', now()->toDateString());
                    });
            })
            ->exists();

        if ($hasPastDueLoan || $hasOverdueSchedule) {
            throw ValidationException::withMessages([
                'user_id' => 'Board Policy [HARD]: Borrower has a past-due or defaulted loan and is disqualified from applying for any other loan until the account is settled in full.',
            ]);
        }

        if ($borrower->memberProfile?->credit_standing === 'demoted') {
            throw ValidationException::withMessages([
                'user_id' => 'Board Policy [HARD]: Borrower credit standing is demoted after default and requires rehabilitation clearance before restarting at Cycle 1.',
            ]);
        }
    }

    /**
     * Determine the borrower's effective loan cycle for a given product.
     * After default & rehabilitation, the borrower restarts at Cycle 1 while full history remains in `loans` for XGBoost.
     */
    public function effectiveCycleNumber(User $borrower, LoanProduct $product): int
    {
        $profile = $borrower->memberProfile;
        $query = Loan::query()
            ->where('user_id', $borrower->id)
            ->where('loan_product_id', $product->id)
            ->whereIn('status', [LoanStatus::FullyPaid->value, LoanStatus::Closed->value]);

        if ($profile?->rehabilitated_at !== null) {
            $query->where('disbursed_at', '>=', $profile->rehabilitated_at);
        }

        return $query->count() + 1;
    }

    /**
     * Compute deterministic product ceiling per Section 6 & 7 rules.
     * Deterministic ceilings ALWAYS win after XGBoost recommendations.
     *
     * @param  array<string, mixed>  $context
     * @return array{
     *     product_code: string,
     *     ceiling: float,
     *     cycle_number: int,
     *     formula_breakdown: array<string, mixed>
     * }
     */
    public function computeDeterministicCeiling(User $borrower, LoanProduct $product, array $context = []): array
    {
        $profile = $borrower->memberProfile;
        $pds = $borrower->personalDataSheet;
        $cycle = (int) ($context['cycle_number'] ?? $this->effectiveCycleNumber($borrower, $product));

        if ($product->code === 'microfinance') {
            $caps = $this->policy->getArray('lending.microfinance_cycle_caps', [
                '1' => 2000.00,
                '2' => 4000.00,
                '3' => 8000.00,
                '4' => 10000.00,
                'max' => 25000.00,
            ]);

            $maxCap = (float) ($caps['max'] ?? $product->max_amount ?? 25000.00);
            $ceiling = match (true) {
                $cycle <= 1 => (float) ($caps['1'] ?? 2000.00),
                $cycle === 2 => (float) ($caps['2'] ?? 4000.00),
                $cycle === 3 => (float) ($caps['3'] ?? 8000.00),
                $cycle === 4 => (float) ($caps['4'] ?? 10000.00),
                default => $maxCap,
            };

            return [
                'product_code' => 'microfinance',
                'ceiling' => round(min($ceiling, $maxCap), 2),
                'cycle_number' => $cycle,
                'formula_breakdown' => [
                    'rule' => 'microfinance_cycle_cap',
                    'cycle' => $cycle,
                    'max_cap' => $maxCap,
                ],
            ];
        }

        if ($product->code === 'agricultural') {
            $perHectare = $this->policy->getFloat('lending.agricultural_ceiling_per_hectare', 50000.00);
            $tenureFactors = $this->policy->getArray('lending.agricultural_tenure_factors', [
                'land_owner' => 1.00,
                'tenant' => 0.50,
                'farm_maintainer' => 0.25,
            ]);

            $hectares = (float) ($context['land_area_ha'] ?? $pds?->land_area_ha ?? $profile?->farm_size_ha ?? 0.0);
            $rawTenure = strtolower(trim((string) ($context['land_tenure'] ?? $pds?->land_tenure ?? $profile?->land_tenure ?? '')));

            $normalizedTenure = match ($rawTenure) {
                'land_owner', 'land owner', 'owner', 'owned' => 'land_owner',
                'tenant' => 'tenant',
                'farm_maintainer', 'farm maintainer', 'maintainer' => 'farm_maintainer',
                default => $rawTenure,
            };

            if ($hectares <= 0 || ! array_key_exists($normalizedTenure, $tenureFactors)) {
                throw ValidationException::withMessages([
                    'land_tenure' => 'Agricultural Loan requires valid rice production land area (hectares > 0) and land tenure (land_owner, tenant, or farm_maintainer).',
                ]);
            }

            $factor = (float) $tenureFactors[$normalizedTenure];
            $ceiling = round($hectares * $perHectare * $factor, 2);

            return [
                'product_code' => 'agricultural',
                'ceiling' => $ceiling,
                'cycle_number' => $cycle,
                'formula_breakdown' => [
                    'rule' => 'agricultural_hectare_tenure',
                    'hectares' => $hectares,
                    'per_hectare_land_owner' => $perHectare,
                    'land_tenure' => $normalizedTenure,
                    'tenure_factor' => $factor,
                ],
            ];
        }

        if ($product->code === 'relod') {
            $ratioPct = $this->policy->getFloat('lending.relod_deposit_ratio_pct', 85.00);
            $shareCapital = (float) ($context['share_capital'] ?? $profile?->share_capital_balance ?? 0.0);
            $savings = (float) ($context['savings'] ?? $profile?->savings_balance ?? 0.0);
            $depositBase = round($shareCapital + $savings, 2);
            $baseCeiling = round($depositBase * ($ratioPct / 100.0), 2);

            $effectiveCeiling = $baseCeiling;
            $upliftAppliedPct = 0.0;

            // Optional first-renewal uplift (25% up to 75%) for Class A members
            $previousPrincipal = (float) ($context['previous_relod_principal'] ?? 0.0);
            $requestedUpliftPct = (float) ($context['renewal_uplift_pct'] ?? 0.0);
            $isClassA = (bool) ($context['is_class_a'] ?? $profile?->is_class_a ?? false);

            if ($cycle >= 2 && $isClassA && $previousPrincipal > 0 && $requestedUpliftPct > 0) {
                $minUplift = $this->policy->getFloat('lending.relod_renewal_uplift_min_pct', 25.00);
                $maxUplift = $this->policy->getFloat('lending.relod_renewal_uplift_max_pct', 75.00);
                $upliftAppliedPct = max($minUplift, min($maxUplift, $requestedUpliftPct));
                $upliftCeiling = round($previousPrincipal * (1 + ($upliftAppliedPct / 100.0)), 2);
                $effectiveCeiling = max($baseCeiling, $upliftCeiling);
            }

            return [
                'product_code' => 'relod',
                'ceiling' => $effectiveCeiling,
                'cycle_number' => $cycle,
                'formula_breakdown' => [
                    'rule' => 'relod_deposit_ratio',
                    'share_capital' => $shareCapital,
                    'savings' => $savings,
                    'deposit_base' => $depositBase,
                    'deposit_ratio_pct' => $ratioPct,
                    'base_ceiling' => $baseCeiling,
                    'renewal_uplift_pct' => $upliftAppliedPct,
                ],
            ];
        }

        return [
            'product_code' => $product->code,
            'ceiling' => round((float) $product->max_amount, 2),
            'cycle_number' => $cycle,
            'formula_breakdown' => ['rule' => 'product_max_amount'],
        ];
    }

    /**
     * Enforce deterministic ceiling AFTER model recommendation:
     * Deterministic ceiling ALWAYS wins over both requested amount and XGBoost recommendation.
     *
     * @return array{
     *     requested_amount: float,
     *     deterministic_ceiling: float,
     *     model_recommended_amount: float|null,
     *     effective_max_approvable: float,
     *     capped_amount: float,
     *     was_capped: bool
     * }
     */
    public function clampWithModelRecommendation(
        float $requestedAmount,
        float $deterministicCeiling,
        ?float $modelRecommendedAmount = null,
    ): array {
        $effectiveMax = $modelRecommendedAmount !== null
            ? round(min($deterministicCeiling, max(0.0, $modelRecommendedAmount)), 2)
            : round($deterministicCeiling, 2);

        $capped = round(min($requestedAmount, $deterministicCeiling), 2);

        return [
            'requested_amount' => round($requestedAmount, 2),
            'deterministic_ceiling' => round($deterministicCeiling, 2),
            'model_recommended_amount' => $modelRecommendedAmount !== null ? round($modelRecommendedAmount, 2) : null,
            'effective_max_approvable' => $effectiveMax,
            'capped_amount' => $capped,
            'was_capped' => $requestedAmount > $deterministicCeiling,
        ];
    }
}
