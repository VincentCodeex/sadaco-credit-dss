<?php

namespace App\Support;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;

class PortalNavigation
{
    public static function homeRouteFor(User $user): string
    {
        if ($user->account_status !== AccountStatus::Active) {
            return route('registration.status');
        }

        return match ($user->role) {
            UserRole::SuperAdmin => route('super-admin.dashboard'),
            UserRole::Admin => route('admin.dashboard'),
            UserRole::Member => route('member.dashboard'),
            UserRole::NonMember => route('non-member.dashboard'),
            UserRole::MachineOperator => route('operator.dashboard'),
        };
    }

    /**
     * @return list<array{label: string, route: string, pattern: string, icon: string}>
     */
    public static function menuFor(UserRole $role): array
    {
        return match ($role) {
            UserRole::SuperAdmin => [
                ['label' => 'Dashboard & Analytics', 'route' => 'super-admin.dashboard', 'pattern' => 'super-admin.dashboard', 'icon' => 'home'],
                ['label' => 'User Accounts & Roles', 'route' => 'super-admin.users', 'pattern' => 'super-admin.users*', 'icon' => 'users'],
                ['label' => 'System Configuration', 'route' => 'super-admin.config', 'pattern' => 'super-admin.config*', 'icon' => 'sliders'],
                ['label' => 'Lending DSS & SHAP', 'route' => 'super-admin.dss', 'pattern' => 'super-admin.dss*', 'icon' => 'cpu'],
                ['label' => 'Livelihood Reward Config', 'route' => 'super-admin.livelihood', 'pattern' => 'super-admin.livelihood*', 'icon' => 'award'],
                ['label' => 'Reports & Analytics', 'route' => 'super-admin.reports', 'pattern' => 'super-admin.reports*', 'icon' => 'chart'],
                ['label' => 'Financial Audit Trails', 'route' => 'super-admin.audit', 'pattern' => 'super-admin.audit*', 'icon' => 'shield'],
            ],
            UserRole::Admin => [
                ['label' => 'Operations Dashboard', 'route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'icon' => 'home'],
                ['label' => 'Non-Member Approvals', 'route' => 'admin.registrations', 'pattern' => 'admin.registrations*', 'icon' => 'user-check'],
                ['label' => 'Membership & PMES', 'route' => 'admin.membership', 'pattern' => 'admin.membership*', 'icon' => 'clipboard'],
                ['label' => 'Members & e-Passbooks', 'route' => 'admin.members', 'pattern' => 'admin.members*', 'icon' => 'book'],
                ['label' => 'Loan Processing & DSS', 'route' => 'admin.loans', 'pattern' => 'admin.loans*', 'icon' => 'banknotes'],
                ['label' => 'Facilities & Operators', 'route' => 'admin.facilities', 'pattern' => 'admin.facilities*', 'icon' => 'tractor'],
                ['label' => 'Livelihood Rewards', 'route' => 'admin.livelihood', 'pattern' => 'admin.livelihood*', 'icon' => 'award'],
                ['label' => 'Reports Center', 'route' => 'admin.reports', 'pattern' => 'admin.reports*', 'icon' => 'chart'],
            ],
            UserRole::Member => [
                ['label' => 'Member Dashboard', 'route' => 'member.dashboard', 'pattern' => 'member.dashboard', 'icon' => 'home'],
                ['label' => 'e-Passbook', 'route' => 'member.passbook', 'pattern' => 'member.passbook*', 'icon' => 'book'],
                ['label' => 'My Loans & Applications', 'route' => 'member.loans', 'pattern' => 'member.loans*', 'icon' => 'banknotes'],
                ['label' => 'Facility Bookings', 'route' => 'member.facilities', 'pattern' => 'member.facilities*', 'icon' => 'tractor'],
                ['label' => 'Membership & PMES', 'route' => 'member.membership', 'pattern' => 'member.membership*', 'icon' => 'clipboard'],
                ['label' => 'Profile & Notifications', 'route' => 'member.profile', 'pattern' => 'member.profile*', 'icon' => 'user'],
            ],
            UserRole::NonMember => [
                ['label' => 'Non-Member Dashboard', 'route' => 'non-member.dashboard', 'pattern' => 'non-member.dashboard', 'icon' => 'home'],
                ['label' => 'Facility Bookings', 'route' => 'non-member.facilities', 'pattern' => 'non-member.facilities*', 'icon' => 'tractor'],
                ['label' => 'Apply for Membership', 'route' => 'non-member.membership', 'pattern' => 'non-member.membership*', 'icon' => 'clipboard'],
                ['label' => 'Registration Status', 'route' => 'registration.status', 'pattern' => 'registration.status', 'icon' => 'user-check'],
            ],
            UserRole::MachineOperator => [
                ['label' => 'Operator Dashboard', 'route' => 'operator.dashboard', 'pattern' => 'operator.dashboard', 'icon' => 'home'],
                ['label' => 'Assigned Jobs & Outputs', 'route' => 'operator.jobs', 'pattern' => 'operator.jobs*', 'icon' => 'tractor'],
                ['label' => 'Job History', 'route' => 'operator.history', 'pattern' => 'operator.history*', 'icon' => 'clipboard'],
                ['label' => 'Maintenance Reports', 'route' => 'operator.maintenance', 'pattern' => 'operator.maintenance*', 'icon' => 'wrench'],
            ],
        };
    }
}
