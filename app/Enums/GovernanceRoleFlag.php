<?php

namespace App\Enums;

enum GovernanceRoleFlag: string
{
    case BoardChair = 'board_chair';
    case BoardMember = 'board_member';
    case CreditChair = 'credit_chair';
    case CreditMember = 'credit_member';
    case Treasurer = 'treasurer';
    case AssistantTreasurer = 'assistant_treasurer';
    case Secretary = 'secretary';
    case GeneralManager = 'general_manager';
    case AccountOfficer = 'account_officer';
    case Cashier = 'cashier';
    case Bookkeeper = 'bookkeeper';
    case Accountant = 'accountant';
    case AuditorReadonly = 'auditor_readonly';
    case EduCommittee = 'edu_committee';

    public function label(): string
    {
        return match ($this) {
            self::BoardChair => 'Board Chairperson',
            self::BoardMember => 'Board of Directors Member',
            self::CreditChair => 'Credit Committee Chairperson',
            self::CreditMember => 'Credit Committee Member',
            self::Treasurer => 'Treasurer',
            self::AssistantTreasurer => 'Assistant Treasurer',
            self::Secretary => 'Corporate Secretary',
            self::GeneralManager => 'General Manager',
            self::AccountOfficer => 'Account Officer',
            self::Cashier => 'Cashier',
            self::Bookkeeper => 'Bookkeeper',
            self::Accountant => 'Accountant',
            self::AuditorReadonly => 'Audit Committee (Read-Only)',
            self::EduCommittee => 'Education & Training Committee',
        };
    }

    public function isCreditCommittee(): bool
    {
        return in_array($this, [self::CreditChair, self::CreditMember], true);
    }

    public function isBoard(): bool
    {
        return in_array($this, [self::BoardChair, self::BoardMember], true);
    }

    public function isReadOnlyAuditor(): bool
    {
        return $this === self::AuditorReadonly;
    }
}
