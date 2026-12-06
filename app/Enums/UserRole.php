<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Member = 'member';
    case NonMember = 'non_member';
    case MachineOperator = 'machine_operator';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin',
            self::Member => 'Member',
            self::NonMember => 'Non-Member',
            self::MachineOperator => 'Machine Operator',
        };
    }

    public function canAccessMobile(): bool
    {
        return in_array($this, [
            self::Member,
            self::NonMember,
            self::MachineOperator,
        ], true);
    }
}
