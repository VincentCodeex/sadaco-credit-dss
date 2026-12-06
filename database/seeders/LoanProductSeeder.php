<?php

namespace Database\Seeders;

use App\Models\LoanProduct;
use Illuminate\Database\Seeder;

class LoanProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'code' => 'microfinance',
                'name' => 'Microfinance Loan',
                'description' => 'Short-term livelihood and small enterprise financing for SADACO Members. Default rates configurable by Super Admin.',
                'interest_rate' => 2.0000,
                'interest_type' => 'diminishing',
                'processing_fee_rate' => 2.0000,
                'insurance_rate' => 1.0000,
                'retention_rate' => 5.0000,
                'other_deductions_json' => [],
                'late_penalty_rate' => 2.0000,
                'penalty_grace_days' => 5,
                'min_amount' => 3000.00,
                'max_amount' => 50000.00,
                'min_term_months' => 3,
                'max_term_months' => 12,
                'cbu_multiplier' => 3.00,
                'cycle_rules_json' => [
                    '1' => 10000.00,
                    '2' => 20000.00,
                    '3' => 35000.00,
                    '4+' => 50000.00,
                ],
                'risk_limit_multipliers_json' => [
                    'low' => 1.00,
                    'medium' => 0.75,
                    'high' => 0.50,
                ],
                'requires_collateral_above' => 25000.00,
                'is_active' => true,
            ],
            [
                'code' => 'agricultural',
                'name' => 'Agricultural Loan',
                'description' => 'Crop production, farm inputs, and harvest-cycle agricultural financing for SADACO Members. Default rates configurable by Super Admin.',
                'interest_rate' => 1.5000,
                'interest_type' => 'diminishing',
                'processing_fee_rate' => 2.0000,
                'insurance_rate' => 1.0000,
                'retention_rate' => 5.0000,
                'other_deductions_json' => [],
                'late_penalty_rate' => 2.0000,
                'penalty_grace_days' => 7,
                'min_amount' => 5000.00,
                'max_amount' => 150000.00,
                'min_term_months' => 4,
                'max_term_months' => 12,
                'cbu_multiplier' => 3.50,
                'cycle_rules_json' => [
                    '1' => 25000.00,
                    '2' => 50000.00,
                    '3' => 100000.00,
                    '4+' => 150000.00,
                ],
                'risk_limit_multipliers_json' => [
                    'low' => 1.00,
                    'medium' => 0.75,
                    'high' => 0.50,
                ],
                'requires_collateral_above' => 50000.00,
                'is_active' => true,
            ],
            [
                'code' => 'relod',
                'name' => 'Regular Loan Against Deposit (RELOD)',
                'description' => 'Regular loan backed by Member Share Capital / CBU / Savings deposits. Default rates configurable by Super Admin.',
                'interest_rate' => 1.2500,
                'interest_type' => 'diminishing',
                'processing_fee_rate' => 1.5000,
                'insurance_rate' => 1.0000,
                'retention_rate' => 3.0000,
                'other_deductions_json' => [],
                'late_penalty_rate' => 1.5000,
                'penalty_grace_days' => 5,
                'min_amount' => 2000.00,
                'max_amount' => 200000.00,
                'min_term_months' => 3,
                'max_term_months' => 24,
                'cbu_multiplier' => 0.90,
                'cycle_rules_json' => [
                    '1' => 50000.00,
                    '2' => 100000.00,
                    '3' => 150000.00,
                    '4+' => 200000.00,
                ],
                'risk_limit_multipliers_json' => [
                    'low' => 1.00,
                    'medium' => 0.85,
                    'high' => 0.70,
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
