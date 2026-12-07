<?php

namespace Database\Seeders;

use App\Models\PolicySetting;
use Illuminate\Database\Seeder;

class PolicySettingsSeeder extends Seeder
{
    public function run(): void
    {
        $effectiveDate = '2026-01-01';

        $policies = [
            // 1. Organization Snapshot (Amended Articles 2017)
            ['organization', 'org.name', 'Cooperative Official Name', 'San Agustin DAVSUR Agriculture Cooperative', 'Amendment 9520-11018448-1'],
            ['organization', 'org.short_name', 'Cooperative Acronym', 'SADACO', 'Amendment 9520-11018448-1'],
            ['organization', 'org.legacy_alias', 'Legacy Cooperative Name', 'San Agustin Farmers Cooperative (SAFCO)', 'Articles 2009'],
            ['organization', 'org.cda_reg_no', 'CDA Registration Number', '9520-11018448', 'CDA Registration'],
            ['organization', 'org.cda_amendment_no', 'CDA Amendment Number', '9520-11018448-1', 'Amended 30 Mar 2017'],
            ['organization', 'org.office_address', 'Official Office / Warehouse Address', 'SADACO Office/Warehouse, Purok 5 (District 5), San Agustin, Digos City 8002, Davao del Sur', 'Amended Articles 2017'],
            ['organization', 'org.area_of_operation', 'Area of Operation / Common Bond Province', 'Davao del Sur', 'Amended By-Laws 2017'],
            ['organization', 'org.authorized_share_capital', 'Authorized Share Capital (PHP)', 5000000.00, 'Amended Articles 2017'],
            ['organization', 'org.authorized_shares', 'Authorized Common Shares', 10000, 'Amended Articles 2017'],
            ['organization', 'org.share_par_value', 'Par Value Per Share (PHP)', 500.00, 'Amended Articles 2017'],
            ['organization', 'org.fiscal_year_start', 'Fiscal Year Start (MM-DD)', '01-01', 'Amended By-Laws 2017'],
            ['organization', 'org.fiscal_year_end', 'Fiscal Year End (MM-DD)', '12-31', 'Amended By-Laws 2017'],

            // 3. Membership Rules (Bylaws + Application Form)
            ['membership', 'membership.fee', 'Membership Application Fee (PHP)', 200.00, 'Amended By-Laws 2017'],
            ['membership', 'membership.min_shares_subscribed', 'Minimum Subscribed Shares on Entry', 4, 'Amended By-Laws 2017'],
            ['membership', 'membership.min_shares_paid_on_approval', 'Minimum Paid Shares on Approval', 1, 'Amended By-Laws 2017'],
            ['membership', 'membership.subscription_buildup_years', 'Initial Subscribed Capital Build-Up Window (Years)', 2, 'Application for Membership'],
            ['membership', 'membership.max_share_ownership_pct', 'Maximum Single-Member Share Ownership (%)', 10.00, 'RA 9520 / By-Laws'],
            ['membership', 'membership.board_decision_days', 'Board Membership Decision Window (Days)', 30, 'Amended By-Laws 2017'],
            ['membership', 'membership.appeal_decision_days', 'General Assembly Appeal Decision Window (Days)', 30, 'Amended By-Laws 2017'],
            ['membership', 'membership.voluntary_termination_notice_days', 'Voluntary Termination Notice Period (Days)', 60, 'Amended By-Laws 2017'],
            ['membership', 'membership.involuntary_appeal_days', 'Involuntary Termination Appeal Window (Days)', 30, 'Amended By-Laws 2017'],
            ['membership', 'membership.offset_loans_on_termination', 'Offset Outstanding Loans Against Share Refund on Termination', true, 'ASSUMPTION Default'],
            ['membership', 'membership.allow_associate_members', 'Enable Associate Membership Class', false, 'Amended By-Laws 2017'],

            // 4. Capital & CBU Rules (BR 029-2026 + By-Laws)
            ['capital', 'capital.min_annual_subscription', 'Minimum Annual Share Subscription / CBU (PHP)', 1000.00, 'BR No. 029, Series of 2026'],
            ['capital', 'capital.min_monthly_cbu', 'Minimum Monthly Subscription Installment (PHP)', 83.34, 'BR No. 029, Series of 2026'],
            ['capital', 'capital.min_isc_patronage_cbu_pct', 'Minimum % of Annual ISC & Patronage Credited to CBU', 50.00, 'BR No. 029, Series of 2026'],
            ['capital', 'capital.allow_preferred_shares', 'Allow Preferred Share Issuance', false, 'Amended Articles 2017'],
            ['capital', 'capital.certificate_paid_threshold_pct', 'Subscription Paid % Required Before Issuing Share Certificate', 100.00, 'Amended By-Laws 2017'],
            ['capital', 'capital.share_transfer_min_holding_years', 'Minimum Share Holding Period Before Transfer (Years)', 1, 'Amended By-Laws 2017'],
            ['capital', 'capital.share_transfer_fee', 'Share Transfer Processing Fee (PHP)', 50.00, 'Board Policy'],

            // 5 & 6. Lending Governance & Current Form Policies
            ['lending', 'lending.approval_chain', 'Loan Multi-Step Approval Chain', ['credit_chair', 'account_officer', 'general_manager', 'assistant_treasurer', 'board_chair'], 'Current Loan Agreement Forms'],
            ['lending', 'lending.require_spouse_signature', 'Require Maker Spouse Signature on Loan Forms', false, 'Board Policy'],
            ['lending', 'lending.require_comaker_signature', 'Require Co-Maker Signature on Loan Forms', false, 'Board Policy'],
            ['lending', 'lending.max_restructurings_per_loan', 'Maximum Past-Due Restructurings Per Loan', 1, 'Current Loan Agreement Forms'],
            ['lending', 'lending.demand_letters_before_lawsuit', 'Required Demand Letters Before Legal Action', 3, 'Current Loan Agreement Forms'],
            ['lending', 'lending.default_days_past_due_threshold', 'Days Past Due Threshold for Default/Delinquency Label', 30, 'Board Policy'],
            ['lending', 'lending.past_due_continue_regular_interest', 'Continue Regular Monthly Interest While Past Due', true, 'ASSUMPTION Default'],
            ['lending', 'lending.penalty_base', 'Late Penalty Calculation Base', 'outstanding_balance', 'Current Loan Agreement Forms'],
            ['lending', 'lending.microfinance_cycle_caps', 'Micro Finance Cycle Loan Ceilings (PHP)', ['1' => 2000.00, '2' => 4000.00, '3' => 8000.00, '4' => 10000.00, 'max' => 25000.00], 'Micro Finance Loan Agreement'],
            ['lending', 'lending.agricultural_ceiling_per_hectare', 'Agricultural Loan Ceiling Per Hectare for Land Owner (PHP)', 50000.00, 'Agricultural Loan Agreement'],
            ['lending', 'lending.agricultural_tenure_factors', 'Agricultural Loan Land Tenure Multipliers', ['land_owner' => 1.00, 'tenant' => 0.50, 'farm_maintainer' => 0.25], 'Agricultural Loan Agreement'],
            ['lending', 'lending.agricultural_require_facility_usage', 'Require Pre/Post-Harvest Facility Usage for Agricultural Loan', true, 'Agricultural Loan Agreement'],
            ['lending', 'lending.relod_deposit_ratio_pct', 'RELOD Maximum % of Share Capital + Savings Deposit', 85.00, 'RELOD Loan Agreement'],
            ['lending', 'lending.relod_renewal_uplift_min_pct', 'RELOD Renewal Uplift Minimum (%)', 25.00, 'RELOD Loan Agreement'],
            ['lending', 'lending.relod_renewal_uplift_max_pct', 'RELOD Renewal Uplift Maximum (%)', 75.00, 'RELOD Loan Agreement'],
            ['lending', 'lending.relod_interest_basis', 'RELOD Interest Basis (monthly or flat)', 'monthly', 'ASSUMPTION Default'],
            ['lending', 'lending.relod_deduct_prepaid_interest', 'Deduct Pre-Paid Interest From RELOD Proceeds', false, 'ASSUMPTION Default'],
            ['lending', 'lending.class_a_min_membership_years', 'Class A Member Minimum Active Years', 2, 'ASSUMPTION Default'],

            // 8. Surplus & Patronage Rules (Bylaws)
            ['surplus', 'surplus.reserve_fund_pct', 'Statutory Reserve Fund Allocation (%)', 10.00, 'Amended By-Laws 2017'],
            ['surplus', 'surplus.cetf_local_pct', 'Education & Training Fund — Local Share (%)', 5.00, 'Amended By-Laws 2017'],
            ['surplus', 'surplus.cetf_federation_pct', 'Education & Training Fund — Union/Federation Share (%)', 5.00, 'Amended By-Laws 2017'],
            ['surplus', 'surplus.cdf_pct', 'Community Development Fund (%)', 3.00, 'Amended By-Laws 2017'],
            ['surplus', 'surplus.optional_fund_pct', 'Optional / Land & Building Fund (%)', 7.00, 'Amended By-Laws 2017'],
            ['surplus', 'surplus.isc_and_patronage_pct', 'Interest on Share Capital & Patronage Refund Pool (%)', 70.00, 'Amended By-Laws 2017'],
            ['surplus', 'patronage.non_member_conversion_years', 'Non-Member Patronage Conversion Window (Years)', 2, 'Amended By-Laws 2017'],
            ['surplus', 'patronage.non_member_forfeit_target', 'Expired Non-Member Patronage Target Fund', 'reserve_fund', 'Amended By-Laws 2017'],

            // 9 & 10. Governance & CDA CAPR Deadlines
            ['governance', 'governance.ga_deadline_days_after_fy', 'Annual GA Deadline After Fiscal Year-End (Days)', 90, 'Amended By-Laws 2017'],
            ['governance', 'governance.ga_notice_days', 'Minimum Written Notice Before GA (Days)', 7, 'Amended By-Laws 2017'],
            ['governance', 'governance.ga_quorum_pct', 'General Assembly Quorum Requirement (%)', 25.00, 'Amended By-Laws 2017'],
            ['governance', 'governance.director_min_membership_years', 'Director Candidate Minimum Years in Good Standing', 2, 'Amended By-Laws 2017'],
            ['governance', 'governance.capr_deadline_days_after_fy', 'CDA CAPR Submission Deadline After Year-End (Days)', 120, 'RA 9520 / CDA Rules'],
        ];

        foreach ($policies as [$group, $key, $label, $value, $resolution]) {
            $existing = PolicySetting::query()
                ->where('key', $key)
                ->whereDate('effective_date', $effectiveDate)
                ->first();

            $payload = [
                'group' => $group,
                'key' => $key,
                'effective_date' => $effectiveDate,
                'label' => $label,
                'value_json' => ['value' => $value],
                'board_resolution_no' => $resolution,
                'is_active' => true,
            ];

            if ($existing) {
                $existing->update($payload);
            } else {
                PolicySetting::query()->create($payload);
            }
        }
    }
}
