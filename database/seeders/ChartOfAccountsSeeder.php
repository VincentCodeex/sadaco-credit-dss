<?php

namespace Database\Seeders;

use App\Models\ChartOfAccount;
use Illuminate\Database\Seeder;

class ChartOfAccountsSeeder extends Seeder
{
    public function run(): void
    {
        // Standard Chart of Accounts for Philippine Cooperatives (CDA)
        $accounts = [
            ['1010', 'Cash on Hand', 'asset', null],
            ['1020', 'Cash in Bank', 'asset', null],
            ['1030', 'Petty Cash Fund', 'asset', null],
            ['1110', 'Loans Receivable — Micro Finance', 'asset', null],
            ['1120', 'Loans Receivable — Agricultural', 'asset', null],
            ['1130', 'Loans Receivable — RELOD', 'asset', null],
            ['1140', 'Interest and Penalties Receivable', 'asset', null],
            ['2010', 'Savings Deposits Payable', 'liability', null],
            ['2020', 'Loan Insurance Premiums Payable', 'liability', null],
            ['2030', 'Non-Member Patronage Refund Fund Payable', 'liability', null],
            ['2040', 'Membership Fee Refund Payable', 'liability', null],
            ['2050', 'Due to Union / Federation (CETF)', 'liability', null],
            ['2060', 'Interest on Share Capital & Patronage Payable', 'liability', null],
            ['3010', 'Paid-Up Share Capital — Common', 'equity', null],
            ['3020', 'Capital Build-Up (CBU) / Subscribed Share Capital', 'equity', null],
            ['3110', 'Statutory Reserve Fund', 'equity', null],
            ['3120', 'Cooperative Education & Training Fund (Local)', 'equity', null],
            ['3130', 'Community Development Fund', 'equity', null],
            ['3140', 'Optional / Land and Building Fund', 'equity', null],
            ['3150', 'Undivided Net Surplus', 'equity', null],
            ['4010', 'Interest Income from Loans', 'revenue', null],
            ['4020', 'Processing and Service Fee Income', 'revenue', null],
            ['4030', 'Penalty Income on Past-Due Loans', 'revenue', null],
            ['4040', 'Membership Fee Income', 'revenue', null],
            ['4050', 'Pre- and Post-Harvest Facility Service Income', 'revenue', null],
            ['5010', 'Operating and Administrative Expenses', 'expense', null],
        ];

        foreach ($accounts as [$code, $name, $type, $parent]) {
            ChartOfAccount::query()->updateOrCreate(
                ['account_code' => $code],
                [
                    'account_name' => $name,
                    'account_type' => $type,
                    'parent_code' => $parent,
                    'is_active' => true,
                ]
            );
        }
    }
}
