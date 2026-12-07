<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DefaultUsersSeeder::class,
            SystemSettingsSeeder::class,
            PolicySettingsSeeder::class,
            ChartOfAccountsSeeder::class,
            LoanProductSeeder::class,
            FacilitySeeder::class,
            LivelihoodRewardCriteriaSeeder::class,
        ]);
    }
}
