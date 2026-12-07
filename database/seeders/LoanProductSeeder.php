<?php

namespace Database\Seeders;

use App\Models\LoanProduct;
use Illuminate\Database\Seeder;

class LoanProductSeeder extends Seeder
{
    public function run(): void
    {
        // Board policy defaults from current SADACO Loan Agreement forms (Section 6 — configurable via Super Admin / Policy Settings)
        $products = [
            [
                'code' => 'microfinance',
                'name' => 'Microfinance Loan',
                'description' => 'Cycle-based livelihood financing (Cycle 1 ₱2,000 → ₱4,000 → ₱8,000 → ₱10,000 → up to ₱25,000 capacity-based; 3%/mo, max 6 months).',
                'interest_rate' => 3.0000,
                'interest_type' => 'diminishing',
                'processing_fee_rate' => 0.7500,
                'insurance_rate' => 1.2500,
                'retention_rate' => 0.0000,
                'savings_deduction_rate' => 1.0000,
                'prepaid_interest' => false,
                'requires_facility_usage' => false,
                'max_restructurings' => 1,
                'other_deductions_json' => [],
                'late_penalty_rate' => 1.0000,
                'penalty_grace_days' => 0,
                'min_amount' => 2000.00,
                'max_amount' => 25000.00,
                'min_term_months' => 1,
                'max_term_months' => 6,
                'cbu_multiplier' => 3.00,
                'cycle_rules_json' => [
                    '1' => 2000.00,
                    '2' => 4000.00,
                    '3' => 8000.00,
                    '4' => 10000.00,
                    '5+' => 25000.00,
                ],
                'risk_limit_multipliers_json' => [
                    'low' => 1.00,
                    'medium' => 0.75,
                    'high' => 0.50,
                ],
                'policy_rules_json' => [
                    'ceiling_mode' => 'microfinance_cycle',
                ],
                'requires_collateral_above' => null,
                'is_active' => true,
            ],
            [
                'code' => 'agricultural',
                'name' => 'Agricultural Loan',
                'description' => 'Rice production financing (₱50,000/ha Land Owner, 50% Tenant, 25% Farm Maintainer; 3%/mo, 6 months / one cropping season, pre/post-harvest facility usage required).',
                'interest_rate' => 3.0000,
                'interest_type' => 'diminishing',
                'processing_fee_rate' => 0.5000,
                'insurance_rate' => 0.0000,
                'retention_rate' => 2.0000,
                'savings_deduction_rate' => 1.0000,
                'prepaid_interest' => false,
                'requires_facility_usage' => true,
                'max_restructurings' => 1,
                'other_deductions_json' => [],
                'late_penalty_rate' => 1.0000,
                'penalty_grace_days' => 0,
                'min_amount' => 2000.00,
                'max_amount' => 500000.00,
                'min_term_months' => 1,
                'max_term_months' => 6,
                'cbu_multiplier' => 3.50,
                'cycle_rules_json' => [
                    '1' => 100000.00,
                    '2' => 200000.00,
                    '3' => 300000.00,
                    '4+' => 500000.00,
                ],
                'risk_limit_multipliers_json' => [
                    'low' => 1.00,
                    'medium' => 0.75,
                    'high' => 0.50,
                ],
                'policy_rules_json' => [
                    'ceiling_mode' => 'agricultural_hectare_tenure',
                    'per_hectare_land_owner' => 50000.00,
                    'tenure_factors' => [
                        'land_owner' => 1.00,
                        'tenant' => 0.50,
                        'farm_maintainer' => 0.25,
                    ],
                ],
                'requires_collateral_above' => 50000.00,
                'is_active' => true,
            ],
            [
                'code' => 'relod',
                'name' => 'Regular Loan Against Deposit (RELOD)',
                'description' => 'Deposit-backed regular loan (max 85% of share capital + savings, 25%–75% first-renewal uplift for Class A members; 2% interest, 12 months).',
                'interest_rate' => 2.0000,
                'interest_type' => 'diminishing',
                'processing_fee_rate' => 0.5000,
                'insurance_rate' => 0.0000,
                'retention_rate' => 2.0000,
                'savings_deduction_rate' => 1.0000,
                'prepaid_interest' => true,
                'requires_facility_usage' => false,
                'max_restructurings' => 1,
                'other_deductions_json' => [],
                'late_penalty_rate' => 1.0000,
                'penalty_grace_days' => 0,
                'min_amount' => 2000.00,
                'max_amount' => 500000.00,
                'min_term_months' => 1,
                'max_term_months' => 12,
                'cbu_multiplier' => 0.85,
                'cycle_rules_json' => [
                    '1' => 100000.00,
                    '2' => 200000.00,
                    '3' => 300000.00,
                    '4+' => 500000.00,
                ],
                'risk_limit_multipliers_json' => [
                    'low' => 1.00,
                    'medium' => 0.85,
                    'high' => 0.70,
                ],
                'policy_rules_json' => [
                    'ceiling_mode' => 'relod_deposit_ratio',
                    'deposit_ratio_pct' => 85.00,
                    'renewal_uplift_min_pct' => 25.00,
                    'renewal_uplift_max_pct' => 75.00,
                ],
                'requires_collateral_above' => null,
                'is_active' => true,
            ],
        ];

        foreach ($products as $product) {
            LoanProduct::query()->updateOrCreate(
                ['code' => $product['code']],
                $product
            );
        }
    }
}
