<?php

namespace App\Http\Controllers\Portal;

use App\Enums\LoanApplicationStatus;
use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use App\Models\DemandLetter;
use App\Models\Loan;
use App\Models\LoanApplication;
use App\Models\LoanDeduction;
use App\Models\LoanPenalty;
use App\Models\LoanRepayment;
use App\Models\LoanRepaymentSchedule;
use App\Models\PassbookTransaction;
use App\Models\User;
use App\Notifications\SadacoNotification;
use App\Services\AuditLogger;
use App\Services\LoanCalculatorService;
use App\Services\PdfDocumentService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminLoanController extends Controller
{
    public function __construct(
        private readonly LoanCalculatorService $calculator,
        private readonly PdfDocumentService $pdfService,
    ) {}

    public function verifyApplication(Request $request, LoanApplication $application): RedirectResponse
    {
        $validated = $request->validate([
            'verified_income' => ['required', 'numeric', 'min:0'],
            'verified_liabilities' => ['required', 'numeric', 'min:0'],
        ]);

        /** @var User $admin */
        $admin = $request->user();

        $application->documents()->update([
            'verification_status' => 'verified',
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);

        if ($application->commitment) {
            $application->commitment->update([
                'verification_status' => 'verified',
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]);
        }

        $application->update([
            'verified_income' => $validated['verified_income'],
            'verified_liabilities' => $validated['verified_liabilities'],
            'status' => LoanApplicationStatus::Verified,
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);

        AuditLogger::record('admin.loan_application.verified', $admin, $application, null, $validated, $request);

        return back()->with('status', "Verified application {$application->application_no}. Ready for DSS assessment and Admin decision.");
    }

    public function decideApplication(Request $request, LoanApplication $application): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'approved_amount' => ['required_if:decision,approved', 'nullable', 'numeric', 'min:1'],
            'decision_remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User $admin */
        $admin = $request->user();

        if ($validated['decision'] === 'rejected') {
            $application->update([
                'status' => LoanApplicationStatus::Rejected,
                'approved_amount' => null,
                'decision_remarks' => $validated['decision_remarks'] ?? null,
                'decided_by' => $admin->id,
                'decided_at' => now(),
            ]);

            $application->user->notify(new SadacoNotification(
                'Loan Application Decision',
                "Your loan application {$application->application_no} was not approved. Remarks: ".($validated['decision_remarks'] ?: 'Please visit the SADACO office for details.'),
                'loan_decision',
            ));

            AuditLogger::record('admin.loan_application.rejected', $admin, $application, null, $validated, $request);

            return back()->with('status', "Loan application {$application->application_no} rejected and Member notified.");
        }

        $approvedAmount = (float) $validated['approved_amount'];
        $product = $application->loanProduct;
        $calc = $this->calculator->calculate($product, $approvedAmount, (int) $application->term_months);

        DB::transaction(function () use ($application, $admin, $approvedAmount, $validated, $calc, $request): void {
            $application->update([
                'status' => LoanApplicationStatus::Approved,
                'approved_amount' => $approvedAmount,
                'decision_remarks' => $validated['decision_remarks'] ?? null,
                'decided_by' => $admin->id,
                'decided_at' => now(),
            ]);

            $memberProfile = $application->user->memberProfile;
            $nextCycle = ((int) ($memberProfile?->current_loan_cycle ?? 0)) + 1;

            if ($memberProfile && $application->latestRiskAssessment) {
                $memberProfile->update([
                    'current_loan_limit' => $application->latestRiskAssessment->recommended_loan_limit,
                ]);
            }

            $loan = Loan::query()->create([
                'loan_no' => 'LN-'.now()->year.'-'.strtoupper(substr(uniqid(), -6)),
                'loan_application_id' => $application->id,
                'user_id' => $application->user_id,
                'loan_product_id' => $application->loan_product_id,
                'principal_amount' => $calc['principal'],
                'interest_rate' => $calc['interest_rate'],
                'term_months' => $calc['term_months'],
                'total_interest' => $calc['total_interest'],
                'total_deductions' => $calc['total_deductions'],
                'net_proceeds' => $calc['net_proceeds'],
                'total_payable' => $calc['total_payable'],
                'outstanding_balance' => $calc['total_payable'],
                'loan_cycle_number' => $nextCycle,
                'status' => LoanStatus::PendingDisbursement,
            ]);

            foreach ($calc['deductions'] as $deduction) {
                LoanDeduction::query()->create([
                    'loan_id' => $loan->id,
                    ...$deduction,
                ]);
            }

            $application->user->notify(new SadacoNotification(
                'Loan Application Approved',
                "Your loan application {$application->application_no} was approved for PHP ".number_format($approvedAmount, 2).' (Net proceeds: PHP '.number_format($calc['net_proceeds'], 2).'). Please coordinate with SADACO for disbursement.',
                'loan_decision',
            ));

            AuditLogger::record('admin.loan_application.approved', $admin, $application, null, [
                'loan_no' => $loan->loan_no,
                'approved_amount' => $approvedAmount,
                'net_proceeds' => $calc['net_proceeds'],
            ], $request);
        });

        return back()->with('status', "Approved {$application->application_no} for PHP ".number_format($approvedAmount, 2).' and calculated loan deductions.');
    }

    public function disburseLoan(Request $request, Loan $loan): RedirectResponse
    {
        if ($loan->status !== LoanStatus::PendingDisbursement) {
            return back()->with('error', 'Only pending-disbursement loans can be disbursed.');
        }

        /** @var User $admin */
        $admin = $request->user();
        $disbursedAt = now();
        $calc = $this->calculator->calculate($loan->loanProduct, (float) $loan->principal_amount, (int) $loan->term_months, $disbursedAt);

        DB::transaction(function () use ($loan, $admin, $disbursedAt, $calc, $request): void {
            $maturityDate = collect($calc['schedule'])->last()['due_date'] ?? $disbursedAt->copy()->addMonths($loan->term_months)->toDateString();

            $loan->update([
                'status' => LoanStatus::Active,
                'disbursed_at' => $disbursedAt,
                'disbursed_by' => $admin->id,
                'maturity_date' => $maturityDate,
            ]);

            $loan->loanApplication->update(['status' => LoanApplicationStatus::Disbursed]);

            $loan->repaymentSchedules()->delete();
            foreach ($calc['schedule'] as $row) {
                LoanRepaymentSchedule::query()->create([
                    'loan_id' => $loan->id,
                    ...$row,
                    'status' => 'upcoming',
                ]);
            }

            $retention = $loan->deductions()->whereIn('deduction_type', ['retention', 'loan_retention_cbu'])->sum('amount');
            if ((float) $retention > 0 && $loan->user->memberProfile) {
                $profile = $loan->user->memberProfile;
                $newCbu = round(((float) $profile->cbu_balance) + (float) $retention, 2);
                $profile->update(['cbu_balance' => $newCbu]);

                PassbookTransaction::query()->create([
                    'user_id' => $loan->user_id,
                    'account_type' => 'cbu',
                    'transaction_type' => 'retention',
                    'amount' => $retention,
                    'balance_after' => $newCbu,
                    'reference_no' => $loan->loan_no,
                    'remarks' => "Loan CBU retention from {$loan->loan_no}",
                    'recorded_by' => $admin->id,
                    'transacted_at' => $disbursedAt,
                ]);
            }

            $savingsDeduction = $loan->deductions()->where('deduction_type', 'savings_deduction')->sum('amount');
            if ((float) $savingsDeduction > 0 && $loan->user->memberProfile) {
                $profile = $loan->user->memberProfile->fresh();
                $newSavings = round(((float) $profile->savings_balance) + (float) $savingsDeduction, 2);
                $profile->update(['savings_balance' => $newSavings]);

                PassbookTransaction::query()->create([
                    'user_id' => $loan->user_id,
                    'account_type' => 'savings',
                    'transaction_type' => 'loan_savings_deduction',
                    'amount' => $savingsDeduction,
                    'balance_after' => $newSavings,
                    'reference_no' => $loan->loan_no,
                    'remarks' => "1% savings deduction from {$loan->loan_no}",
                    'recorded_by' => $admin->id,
                    'transacted_at' => $disbursedAt,
                ]);
            }

            $firstDue = $calc['schedule'][0]['due_date'] ?? $maturityDate;
            $loan->user->notify(new SadacoNotification(
                'Loan Disbursed',
                "Loan {$loan->loan_no} (Net Proceeds: PHP ".number_format((float) $loan->net_proceeds, 2).") has been disbursed. Your first payment due date is {$firstDue}.",
                'loan_due_date',
            ));

            AuditLogger::record('admin.loan.disbursed', $admin, $loan, null, [
                'loan_no' => $loan->loan_no,
                'net_proceeds' => $loan->net_proceeds,
                'maturity_date' => $maturityDate,
            ], $request);
        });

        return back()->with('status', "Disbursed loan {$loan->loan_no} and generated {$loan->term_months} monthly repayment schedules.");
    }

    public function recordRepayment(Request $request, Loan $loan): RedirectResponse
    {
        $validated = $request->validate([
            'schedule_id' => ['nullable', 'exists:loan_repayment_schedules,id'],
            'amount_paid' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date'],
            'or_number' => ['required', 'string', 'max:60'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $admin */
        $admin = $request->user();

        DB::transaction(function () use ($loan, $validated, $admin, $request): void {
            $schedule = ! empty($validated['schedule_id'])
                ? $loan->repaymentSchedules()->findOrFail($validated['schedule_id'])
                : $loan->repaymentSchedules()->where('status', '!=', 'paid')->orderBy('installment_no')->first();

            $amountPaid = (float) $validated['amount_paid'];
            $remainingToAllocate = $amountPaid;

            $penaltyPaid = 0.0;
            $interestPaid = 0.0;
            $principalPaid = 0.0;

            if ($schedule) {
                $unpaidPenalty = max(0.0, (float) $schedule->penalty_due);
                $penaltyPaid = min($remainingToAllocate, $unpaidPenalty);
                $remainingToAllocate = round($remainingToAllocate - $penaltyPaid, 2);

                $alreadyAppliedNonPenalty = max(0.0, ((float) $schedule->amount_paid) - 0.0);
                $unpaidInterest = max(0.0, ((float) $schedule->interest_due) - min($alreadyAppliedNonPenalty, (float) $schedule->interest_due));
                $interestPaid = min($remainingToAllocate, $unpaidInterest);
                $remainingToAllocate = round($remainingToAllocate - $interestPaid, 2);

                $principalPaid = round($remainingToAllocate, 2);

                $newSchedulePaid = round(((float) $schedule->amount_paid) + $amountPaid, 2);
                $scheduleTotalRequired = round(((float) $schedule->total_due) + ((float) $schedule->penalty_due), 2);
                $isPaid = $newSchedulePaid >= $scheduleTotalRequired;

                $schedule->update([
                    'amount_paid' => $newSchedulePaid,
                    'status' => $isPaid ? 'paid' : 'partial',
                    'paid_at' => $isPaid ? now() : null,
                ]);

                if ($penaltyPaid > 0) {
                    $schedule->penalties()->where('status', 'unpaid')->update(['status' => 'paid']);
                }
            } else {
                $principalPaid = $amountPaid;
            }

            $repayment = LoanRepayment::query()->create([
                'loan_id' => $loan->id,
                'schedule_id' => $schedule?->id,
                'payment_date' => $validated['payment_date'],
                'amount_paid' => $amountPaid,
                'principal_paid' => $principalPaid,
                'interest_paid' => $interestPaid,
                'penalty_paid' => $penaltyPaid,
                'or_number' => trim($validated['or_number']),
                'remarks' => $validated['remarks'] ?? null,
                'recorded_by' => $admin->id,
            ]);

            $nonPenaltyPaid = round($principalPaid + $interestPaid, 2);
            $newOutstanding = round(max(0.0, ((float) $loan->outstanding_balance) - $nonPenaltyPaid), 2);
            $hasRemainingUnpaid = $loan->repaymentSchedules()->where('status', '!=', 'paid')->exists();

            if ($newOutstanding <= 0.0 || ! $hasRemainingUnpaid) {
                $loan->repaymentSchedules()
                    ->where('status', '!=', 'paid')
                    ->update([
                        'status' => 'paid',
                        'paid_at' => now(),
                    ]);

                $loan->update([
                    'outstanding_balance' => 0.00,
                    'status' => LoanStatus::FullyPaid,
                ]);

                if ($loan->user->memberProfile) {
                    $loan->user->memberProfile->update([
                        'current_loan_cycle' => max((int) $loan->user->memberProfile->current_loan_cycle, (int) $loan->loan_cycle_number),
                    ]);
                }
            } else {
                $stillOverdue = $loan->repaymentSchedules()->where('status', 'overdue')->exists();
                $loan->update([
                    'outstanding_balance' => $newOutstanding,
                    'status' => $stillOverdue ? LoanStatus::Overdue : LoanStatus::Active,
                ]);
            }

            $loan->user->notify(new SadacoNotification(
                'Loan Repayment Recorded',
                'Payment of PHP '.number_format($amountPaid, 2)." (OR# {$validated['or_number']}) for loan {$loan->loan_no} was posted. Remaining balance: PHP ".number_format($newOutstanding, 2).'.',
                'repayment',
            ));

            AuditLogger::record('admin.loan.repayment_recorded', $admin, $repayment, null, [
                'loan_no' => $loan->loan_no,
                'amount_paid' => $amountPaid,
                'or_number' => $validated['or_number'],
                'outstanding_balance' => $newOutstanding,
            ], $request);
        });

        return back()->with('status', "Recorded repayment (OR# {$validated['or_number']}) for loan {$loan->loan_no}.");
    }

    public function applyLatePenalty(Request $request, LoanRepaymentSchedule $schedule): RedirectResponse
    {
        $loan = $schedule->loan;
        $daysOverdue = (int) $request->input('days_overdue', max(0, Carbon::parse($schedule->due_date)->diffInDays(now(), false)));

        $unpaid = max(0.0, ((float) $schedule->total_due) - ((float) $schedule->amount_paid));
        $penaltyAmount = $this->calculator->calculateLatePenalty($loan, $unpaid, $daysOverdue);

        if ($penaltyAmount <= 0) {
            return back()->with('error', 'No late penalty applies (within grace period or installment already settled).');
        }

        /** @var User $admin */
        $admin = $request->user();

        DB::transaction(function () use ($loan, $schedule, $daysOverdue, $penaltyAmount, $admin, $request): void {
            $penalty = LoanPenalty::query()->create([
                'loan_id' => $loan->id,
                'schedule_id' => $schedule->id,
                'days_overdue' => $daysOverdue,
                'penalty_amount' => $penaltyAmount,
                'status' => 'unpaid',
                'applied_by' => $admin->id,
                'applied_at' => now(),
                'remarks' => $request->input('remarks'),
            ]);

            $schedule->update([
                'penalty_due' => round(((float) $schedule->penalty_due) + $penaltyAmount, 2),
                'status' => 'overdue',
            ]);

            $loan->update(['status' => LoanStatus::Overdue]);

            $loan->user->notify(new SadacoNotification(
                'Late Payment Penalty Applied',
                'A late penalty of PHP '.number_format($penaltyAmount, 2)." was applied to installment #{$schedule->installment_no} of loan {$loan->loan_no} ({$daysOverdue} days overdue).",
                'loan_due_date',
            ));

            AuditLogger::record('admin.loan.penalty_applied', $admin, $penalty, null, [
                'loan_no' => $loan->loan_no,
                'days_overdue' => $daysOverdue,
                'penalty_amount' => $penaltyAmount,
            ], $request);
        });

        return back()->with('status', 'Applied late payment penalty of PHP '.number_format($penaltyAmount, 2).'.');
    }

    public function generateDemandLetter(Request $request, Loan $loan): RedirectResponse
    {
        $validated = $request->validate([
            'letter_level' => ['required', Rule::in(['1st', '2nd', '3rd'])],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $admin */
        $admin = $request->user();

        $overdueAmount = (float) $loan->repaymentSchedules()
            ->where('status', '!=', 'paid')
            ->get()
            ->sum(fn ($s): float => max(0.0, ((float) $s->total_due) + ((float) $s->penalty_due) - ((float) $s->amount_paid)));

        $overdueAmount = $overdueAmount > 0 ? round($overdueAmount, 2) : (float) $loan->outstanding_balance;

        $letter = DemandLetter::query()->create([
            'loan_id' => $loan->id,
            'letter_level' => $validated['letter_level'],
            'reference_no' => 'DL-'.strtoupper($validated['letter_level']).'-'.now()->year.'-'.strtoupper(substr(uniqid(), -5)),
            'overdue_amount' => $overdueAmount,
            'generated_by' => $admin->id,
            'generated_at' => now(),
            'remarks' => $validated['remarks'] ?? null,
        ]);

        $this->pdfService->generateDemandLetter($letter);

        $loan->user->notify(new SadacoNotification(
            strtoupper($validated['letter_level']).' Demand Letter Issued',
            "A {$validated['letter_level']} Demand Letter ({$letter->reference_no}) has been issued for overdue loan {$loan->loan_no} (PHP ".number_format($overdueAmount, 2).').',
            'demand_letter',
        ));

        AuditLogger::record('admin.demand_letter.generated', $admin, $letter, null, [
            'loan_no' => $loan->loan_no,
            'letter_level' => $validated['letter_level'],
            'reference_no' => $letter->reference_no,
        ], $request);

        return back()->with('status', "Generated {$validated['letter_level']} Demand Letter ({$letter->reference_no}).");
    }
}
