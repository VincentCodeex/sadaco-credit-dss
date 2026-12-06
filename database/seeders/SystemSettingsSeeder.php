<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'group' => 'membership',
                'key' => 'membership_fee',
                'label' => 'Membership Registration Fee (PHP)',
                'value_json' => ['value' => 200.00],
                'description' => 'Configurable default — update with SADACO official membership fee.',
            ],
            [
                'group' => 'membership',
                'key' => 'initial_share_capital',
                'label' => 'Initial Paid-Up Share Capital (PHP)',
                'value_json' => ['value' => 1000.00],
                'description' => 'Configurable default — update with SADACO required initial share capital.',
            ],
            [
                'group' => 'membership',
                'key' => 'share_par_value',
                'label' => 'Par Value Per Share (PHP)',
                'value_json' => ['value' => 100.00],
                'description' => 'Used when computing share count on Share Certificates.',
            ],
            [
                'group' => 'membership',
                'key' => 'annual_share_pledge_minimum',
                'label' => 'Annual Share Pledge Minimum (PHP)',
                'value_json' => ['value' => 2000.00],
                'description' => 'Minimum annual share capital pledge required per Member.',
            ],
            [
                'group' => 'membership',
                'key' => 'required_membership_documents',
                'label' => 'Required Membership Documents Checklist',
                'value_json' => [
                    'value' => [
                        'valid_government_id',
                        'barangay_clearance',
                        'id_photo_2x2',
                        'signed_subscription_agreement',
                    ],
                ],
                'description' => 'Editable checklist of documents verified by Admin before membership approval.',
            ],
            [
                'group' => 'lending',
                'key' => 'demand_letter_days_overdue',
                'label' => 'Demand Letter Overdue Thresholds (Days)',
                'value_json' => [
                    'value' => [
                        '1st' => 15,
                        '2nd' => 30,
                        '3rd' => 60,
                    ],
                ],
                'description' => 'Days overdue before 1st, 2nd, and 3rd demand letters are eligible for generation.',
            ],
            [
                'group' => 'dss',
                'key' => 'risk_probability_thresholds',
                'label' => 'XGBoost Risk Tier Probability Cutoffs',
                'value_json' => [
                    'value' => [
                        'low_max' => 0.30,
                        'medium_max' => 0.60,
                    ],
                ],
                'description' => 'Probability <= low_max = Low Risk; <= medium_max = Medium Risk; > medium_max = High Risk.',
            ],
        ];

        foreach ($settings as $setting) {
            SystemSetting::query()->updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
