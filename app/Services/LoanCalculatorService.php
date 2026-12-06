<?php

namespace App\Services;

use App\Models\Loan;
use App\Models\LoanProduct;
use Carbon\CarbonInterface;

class LoanCalculatorService
{
    /**
     * Compute deductions, total interest, net proceeds, and monthly schedule from configurable LoanProduct rules.
     *
     * @return array{
     *     principal: float,
     *     interest_rate: float,
     *     term_months: int,
     *     total_interest: float,
     *     total_deductions: float,
     *     net_proceeds: float,
     *     total_payable: float,
     *     deductions: list<array{deduction_type: string, label: string, rate_applied: float, amount: float}>,
     *     schedule: list<array{installment_no: int, due_date: string, principal_due: float, interest_due: float, total_due: float}>
     * }
     */
    public function calculate(LoanProduct $product, float $principal, int $termMonths, ?CarbonInterface $disbursementDate = null): array
    {
        $start = ($disbursementDate ?? now())->copy();
        $monthlyRate = ((float) $product->interest_rate) / 100.0;

        $deductions = [];

        if ((float) $product->processing_fee_rate > 0) {
            $deductions[] = [
                'deduction_type' => 'processing_fee',
                'label' => 'Processing Fee ('.number_format((float) $product->processing_fee_rate, 2).'%)',
                'rate_applied' => (float) $product->processing_fee_rate,
                'amount' => round($principal * (((float) $product->processing_fee_rate) / 100.0), 2),
            ];
        }

        if ((float) $product->insurance_rate > 0) {
            $deductions[] = [
                'deduction_type' => 'insurance',
                'label' => 'Loan Insurance ('.number_format((float) $product->insurance_rate, 2).'%)',
                'rate_applied' => (float) $product->insurance_rate,
                'amount' => round($principal * (((float) $product->insurance_rate) / 100.0), 2),
            ];
        }

        if ((float) $product->retention_rate > 0) {
            $deductions[] = [
                'deduction_type' => 'retention',
                'label' => 'CBU / Savings Retention ('.number_format((float) $product->retention_rate, 2).'%)',
                'rate_applied' => (float) $product->retention_rate,
                'amount' => round($principal * (((float) $product->retention_rate) / 100.0), 2),
            ];
        }

        foreach ((array) ($product->other_deductions_json ?? []) as $extra) {
            $label = (string) ($extra['label'] ?? 'Other Deduction');
            $type = (string) ($extra['type'] ?? 'fixed');
            $value = (float) ($extra['value'] ?? 0);
            if ($value <= 0) {
                continue;
            }

            $amount = $type === 'percent'
                ? round($principal * ($value / 100.0), 2)
                : round($value, 2);

            $deductions[] = [
                'deduction_type' => 'other',
                'label' => $label,
                'rate_applied' => $type === 'percent' ? $value : 0.0,
                'amount' => $amount,
            ];
        }

        $totalDeductions = round(array_sum(array_column($deductions, 'amount')), 2);
        $netProceeds = round(max(0.0, $principal - $totalDeductions), 2);

        $schedule = [];
        $remainingPrincipal = $principal;
        $basePrincipalPerMonth = round($principal / $termMonths, 2);
        $totalInterest = 0.0;

        for ($i = 1; $i <= $termMonths; $i++) {
            $principalDue = $i === $termMonths
                ? round($remainingPrincipal, 2)
                : $basePrincipalPerMonth;

            $interestDue = $product->interest_type === 'flat'
                ? round($principal * $monthlyRate, 2)
                : round($remainingPrincipal * $monthlyRate, 2);

            $totalDue = round($principalDue + $interestDue, 2);
            $totalInterest = round($totalInterest + $interestDue, 2);
            $remainingPrincipal = round(max(0.0, $remainingPrincipal - $principalDue), 2);

            $schedule[] = [
                'installment_no' => $i,
                'due_date' => $start->copy()->addMonths($i)->toDateString(),
                'principal_due' => $principalDue,
                'interest_due' => $interestDue,
                'total_due' => $totalDue,
            ];
        }

        $totalPayable = round($principal + $totalInterest, 2);

        return [
            'principal' => round($principal, 2),
            'interest_rate' => (float) $product->interest_rate,
            'term_months' => $termMonths,
            'total_interest' => $totalInterest,
            'total_deductions' => $totalDeductions,
            'net_proceeds' => $netProceeds,
            'total_payable' => $totalPayable,
            'deductions' => $deductions,
            'schedule' => $schedule,
        ];
    }

    public function calculateLatePenalty(Loan $loan, float $unpaidInstallmentAmount, int $daysOverdue): float
    {
        $product = $loan->loanProduct;
        $graceDays = (int) ($product?->penalty_grace_days ?? 0);

        if ($daysOverdue <= $graceDays || $unpaidInstallmentAmount <= 0) {
            return 0.0;
        }

        $penaltyRate = ((float) ($product?->late_penalty_rate ?? 0)) / 100.0;
        $effectiveDays = $daysOverdue - $graceDays;
        $monthsFraction = max(1.0, ceil($effectiveDays / 30.0));

        return round($unpaidInstallmentAmount * $penaltyRate * $monthsFraction, 2);
    }
}
