<?php

namespace Database\Seeders;

use App\Models\LivelihoodRewardCriteria;
use Illuminate\Database\Seeder;

class LivelihoodRewardCriteriaSeeder extends Seeder
{
    public function run(): void
    {
        LivelihoodRewardCriteria::query()->updateOrCreate(
            ['name' => 'SADACO Default Livelihood Reward Policy'],
            [
                'description' => 'Super Admin–configurable eligibility criteria used to identify potentially qualified Members for Admin review and final SADACO personnel approval.',
                'criteria_json' => [
                    'min_membership_months' => 12,
                    'min_cbu_balance' => 5000.00,
                    'min_share_capital' => 2000.00,
                    'min_completed_loans' => 1,
                    'max_overdue_installments' => 0,
                    'require_active_status' => true,
                    'require_paid_annual_pledge' => false,
                ],
                'is_active' => true,
            ]
        );
    }
}
