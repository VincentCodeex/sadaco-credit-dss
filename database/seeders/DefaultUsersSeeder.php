<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DefaultUsersSeeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = User::query()->firstOrCreate(
            ['email' => 'superadmin@sadaco.coop'],
            [
                'name' => 'SADACO Super Admin',
                'phone' => '09000000001',
                'password' => Hash::make('Sadaco@2026!'),
                'role' => UserRole::SuperAdmin,
                'account_status' => AccountStatus::Active,
                'email_verified_at' => now(),
                'approved_at' => now(),
            ]
        );

        User::query()->firstOrCreate(
            ['email' => 'admin@sadaco.coop'],
            [
                'name' => 'SADACO Operations Admin',
                'phone' => '09000000002',
                'password' => Hash::make('Sadaco@2026!'),
                'role' => UserRole::Admin,
                'account_status' => AccountStatus::Active,
                'email_verified_at' => now(),
                'approved_by' => $superAdmin->id,
                'approved_at' => now(),
            ]
        );
    }
}
