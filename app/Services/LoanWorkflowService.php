<?php

namespace App\Services;

use App\Enums\GovernanceRoleFlag;
use App\Enums\LoanApplicationStatus;
use App\Enums\LoanStatus;
use App\Models\ChartOfAccount;
use App\Models\DemandLetter;
use App\Models\FacilityBooking;
use App\Models\Loan;
use App\Models\LoanApplication;
use App\Models\LoanApproval;
use App\Models\LoanProduct;
use App\Models\LoanRepaymentSchedule;
use App\Models\MemberProfile;
use App\Models\Restructuring;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoanWorkflowService
{
    public function __construct(
        private readonly PolicyService $policy,
        private readonly LoanEligibilityService $eligibility,
        private readonly LoanCalculatorService $calculator,
        private readonly CapitalLedgerService $capitalLedger,
        private readonly JournalPostingService $journal,
    ) {}

    /**
     * Submit loan application enforcing:
     * - [HARD] Past-due disqualification
     * - [HARD] Deterministic ceiling calculation & capping
     * - [HARD] Credit Committee applicant automatic routing to Board of Directors
     * - Configurable 5-step approval chain
     * - Optional Maker Spouse & Co-Maker capture
     *
     * @param  array<string, mixed>  $payload
     */
    public function submitApplication(
        User $borrower,
        LoanProduct $product,
        array $payload,
        ?User $encoder = null,
    ): LoanApplication {
        // [HARD] Past-due / defaulted borrower disqualified from any new loan
        $this->eligibility->assertNotDisqualifiedByPastDue($borrower);

        // Policy-configurable spouse & co-maker capture
        if ($this->policy->getBool('lending.require_spouse_signature', false) && empty($payload['spouse_name'])) {
            throw ValidationException::withMessages([
                'spouse_name' => 'Current lending policy requires Maker/Spouse signature details.',
            ]);
        }

        if ($this->policy->getBool('lending.require_comaker_signature', false) && empty($payload['co_maker_name'])) {
            throw ValidationException::withMessages([
                'co_maker_name' => 'Current lending policy requires Co-Maker signature details.',
            ]);
        }

        // Agricultural pre-condition: pre- and post-harvest facility usage (configurable)
        $requireFacility = (bool) $product->requires_facility_usage
            && $this->policy->getBool('lending.agricultural_require_facility_usage', true);

        if ($product->code === 'agricultural' && $requireFacility && ! ($payload['bypass_facility_check'] ?? false)) {
            $hasFacilityBooking = FacilityBooking::query()
                ->where('user_id', $borrower->id)
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->exists();

            if (! $hasFacilityBooking) {
                throw ValidationException::withMessages([
                    'facility_booking' => 'Agricultural Loan policy requires availing SADACO pre- and post-harvest facilities (Tiller, Bao-bao, Thresher) from land preparation to harvest.',
                ]);
            }
        }

        $ceilingInfo = $this->eligibility->computeDeterministicCeiling($borrower, $product, [
            'cycle_number' => $payload['cycle_number'] ?? null,
            'land_area_ha' => $payload['land_area_ha'] ?? null,
            'land_tenure' => $payload['land_tenure'] ?? null,
            'share_capital' => $payload['share_capital'] ?? null,
            'savings' => $payload['savings'] ?? null,
            'previous_relod_principal' => $payload['previous_relod_principal'] ?? null,
            'renewal_uplift_pct' => $payload['renewal_uplift_pct'] ?? null,
            'is_class_a' => $payload['is_class_a'] ?? null,
        ]);

        $requested = round((float) $payload['requested_amount'], 2);
        $ceiling = $ceilingInfo['ceiling'];
        $cappedRequested = round(min($requested, $ceiling), 2);

        $termMonths = (int) ($payload['term_months'] ?? $product->max_term_months);
        if ($termMonths < 1 || $termMonths > (int) $product->max_term_months) {
            throw ValidationException::withMessages([
                'term_months' => "Loan term must be between 1 and {$product->max_term_months} months for {$product->name}.",
            ]);
        }

        // [HARD] If applicant is a Credit Committee member, route to the Board of Directors instead
        $routedToBoard = $borrower->isCreditCommitteeMember();

        return DB::transaction(function () use (
            $borrower,
            $product,
            $payload,
            $encoder,
            $cappedRequested,
            $ceiling,
            $ceilingInfo,
            $termMonths,
            $routedToBoard
        ): LoanApplication {
            $appNo = 'LA-'.now()->format('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

            $application = LoanApplication::query()->create([
                'application_no' => $appNo,
                'user_id' => $borrower->id,
                'loan_product_id' => $product->id,
                'encoded_by' => $encoder?->id ?? $borrower->id,
                'requested_amount' => $cappedRequested,
                'term_months' => $termMonths,
                'loan_purpose' => (string) ($payload['loan_purpose'] ?? 'Cooperative member financing'),
                'maker_name' => (string) ($payload['maker_name'] ?? $borrower->name),
                'spouse_name' => $payload['spouse_name'] ?? null,
                'co_maker_name' => $payload['co_maker_name'] ?? null,
                'co_maker_user_id' => $payload['co_maker_user_id'] ?? null,
                'land_area_ha' => $payload['land_area_ha'] ?? $borrower->personalDataSheet?->land_area_ha,
                'land_tenure' => $payload['land_tenure'] ?? $borrower->personalDataSheet?->land_tenure,
                'loan_cycle_number' => $ceilingInfo['cycle_number'],
                'deterministic_ceiling' => $ceiling,
                'model_recommended_amount' => isset($payload['model_recommended_amount'])
                    ? round(min((float) $payload['model_recommended_amount'], $ceiling), 2)
                    : null,
                'routed_to_board' => $routedToBoard,
                'status' => LoanApplicationStatus::Submitted,
            ]);

            // Create configurable multi-step approval chain (or Board-only chain when Credit Committee member applies)
            $chain = $routedToBoard
                ? [GovernanceRoleFlag::BoardMember->value, GovernanceRoleFlag::BoardChair->value]
                : $this->policy->getArray('lending.approval_chain', [
                    GovernanceRoleFlag::CreditChair->value,
                    GovernanceRoleFlag::AccountOfficer->value,
                    GovernanceRoleFlag::GeneralManager->value,
                    GovernanceRoleFlag::AssistantTreasurer->value,
                    GovernanceRoleFlag::BoardChair->value,
                ]);

            foreach (array_values($chain) as $idx => $roleFlag) {
                $application->approvals()->create([
                    'step_order' => $idx + 1,
                    'role_flag' => (string) $roleFlag,
                    'decision' => 'pending',
                ]);
            }

            AuditLogger::record('loan_application.submitted_policy_checked', $encoder ?? $borrower, $application, newValues: [
                'requested_amount' => $cappedRequested,
                'deterministic_ceiling' => $ceiling,
                'routed_to_board' => $routedToBoard,
                'approval_steps' => $chain,
            ]);

            return $application->load('approvals');
        });
    }

    /**
     * Record a step in the configurable multi-step approval chain with separation of duties
     * and mandatory override justification when overriding XGBoost recommendation.
     */
    public function recordApprovalStep(
        LoanApplication $application,
        int $stepOrder,
        User $approver,
        string $decision,
        ?float $recommendedAmount = null,
        ?string $remarks = null,
        ?string $overrideJustification = null,
    ): LoanApproval {
        if (! in_array($decision, ['recommended', 'approved', 'disapproved'], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Decision must be recommended, approved, or disapproved.',
            ]);
        }

        // [HARD] Separation of duties: encoder and applicant cannot approve
        if ($approver->id === $application->user_id) {
            throw ValidationException::withMessages([
                'approver_id' => 'Bylaws [HARD]: An applicant cannot evaluate or approve their own loan application.',
            ]);
        }

        if ($application->encoded_by !== null && $approver->id === $application->encoded_by) {
            throw ValidationException::withMessages([
                'approver_id' => 'Separation of Duties [HARD]: The staff member who encoded this loan cannot approve it.',
            ]);
        }

        $step = $application->approvals()->where('step_order', $stepOrder)->firstOrFail();

        if (! $approver->hasGovernanceFlag($step->role_flag)) {
            throw ValidationException::withMessages([
                'approver_id' => "Approver does not hold the required governance role flag '{$step->role_flag}' for step {$stepOrder}.",
            ]);
        }

        // Ensure sequential order
        $priorPending = $application->approvals()
            ->where('step_order', '<', $stepOrder)
            ->whereNotIn('decision', ['recommended', 'approved'])
            ->exists();

        if ($priorPending) {
            throw ValidationException::withMessages([
                'step_order' => "Approval step {$stepOrder} cannot be decided before previous approval steps are completed.",
            ]);
        }

        $ceiling = (float) ($application->deterministic_ceiling ?? $application->requested_amount);
        $amount = $recommendedAmount ?? (float) $application->requested_amount;

        if ($decision !== 'disapproved' && $amount > $ceiling) {
            throw ValidationException::withMessages([
                'recommended_amount' => sprintf(
                    'Policy Ceiling [HARD]: Approved/recommended amount (₱%s) cannot exceed the deterministic ceiling (₱%s).',
                    number_format($amount, 2),
                    number_format($ceiling, 2)
                ),
            ]);
        }

        // Mandatory override justification when decision overrides XGBoost recommendation
        if ($decision !== 'disapproved'
            && $application->model_recommended_amount !== null
            && abs($amount - (float) $application->model_recommended_amount) > 0.01
            && trim((string) $overrideJustification) === '') {
            throw ValidationException::withMessages([
                'override_justification' => 'Governance [HARD]: A written justification is mandatory when overriding the XGBoost model recommendation.',
            ]);
        }

        return DB::transaction(function () use (
            $application,
            $step,
            $approver,
            $decision,
            $amount,
            $remarks,
            $overrideJustification
        ): LoanApproval {
            $step->update([
                'approver_id' => $approver->id,
                'decision' => $decision,
                'recommended_amount' => $decision === 'disapproved' ? null : round($amount, 2),
                'remarks' => $remarks,
                'override_justification' => $overrideJustification,
                'decided_at' => now(),
            ]);

            if ($decision === 'disapproved') {
                $application->update([
                    'status' => LoanApplicationStatus::Rejected,
                    'decision_remarks' => $remarks,
                    'decided_by' => $approver->id,
                    'decided_at' => now(),
                ]);
            } else {
                $hasRemainingSteps = $application->approvals()
                    ->where('decision', 'pending')
                    ->exists();

                if (! $hasRemainingSteps) {
                    $application->update([
                        'status' => LoanApplicationStatus::Approved,
                        'approved_amount' => round($amount, 2),
                        'override_justification' => $overrideJustification ?? $application->override_justification,
                        'decision_remarks' => $remarks,
                        'decided_by' => $approver->id,
                        'decided_at' => now(),
                    ]);
                } else {
                    $application->update([
                        'status' => LoanApplicationStatus::UnderReview,
                    ]);
                }
            }

            AuditLogger::record('loan_approval.step_recorded', $approver, $step, newValues: [
                'application_id' => $application->id,
                'step_order' => $step->step_order,
                'role_flag' => $step->role_flag,
                'decision' => $decision,
                'recommended_amount' => $amount,
                'override_justification' => $overrideJustification,
            ]);

            return $step->fresh();
        });
    }

    /**
     * Disburse approved loan with itemized deductions, borrower acknowledgment,
     * automatic CBU retention + Savings ledger postings, and double-entry GL.
     */
    public function disburseLoan(
        LoanApplication $application,
        User $disburser,
        string $borrowerAcknowledgmentRef,
        ?CarbonInterface $disbursementDate = null,
    ): Loan {
        if ($application->status !== LoanApplicationStatus::Approved) {
            throw ValidationException::withMessages([
                'status' => 'Only an approved loan application may be disbursed.',
            ]);
        }

        if (trim($borrowerAcknowledgmentRef) === '') {
            throw ValidationException::withMessages([
                'borrower_acknowledgment_ref' => 'Borrower acknowledgment of itemized deductions and net proceeds is required before disbursement.',
            ]);
        }

        $product = $application->loanProduct;
        $principal = round((float) ($application->approved_amount ?? $application->requested_amount), 2);
        $calc = $this->calculator->calculate($product, $principal, (int) $application->term_months, $disbursementDate);
        $releaseDate = $disbursementDate ?? now();

        return DB::transaction(function () use (
            $application,
            $product,
            $calc,
            $disburser,
            $borrowerAcknowledgmentRef,
            $releaseDate
        ): Loan {
            $loanNo = 'LN-'.$releaseDate->format('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

            $loan = Loan::query()->create([
                'loan_no' => $loanNo,
                'loan_application_id' => $application->id,
                'user_id' => $application->user_id,
                'loan_product_id' => $product->id,
                'principal_amount' => $calc['principal'],
                'interest_rate' => $calc['interest_rate'],
                'term_months' => $calc['term_months'],
                'total_interest' => $calc['total_interest'],
                'total_deductions' => $calc['total_deductions'],
                'net_proceeds' => $calc['net_proceeds'],
                'total_payable' => $calc['total_payable'],
                'outstanding_balance' => $calc['total_payable'],
                'loan_cycle_number' => $application->loan_cycle_number,
                'status' => LoanStatus::Active,
                'disbursed_at' => $releaseDate,
                'disbursed_by' => $disburser->id,
                'maturity_date' => $releaseDate->copy()->addMonths((int) $application->term_months)->toDateString(),
                'deductions_acknowledged_at' => now(),
                'borrower_acknowledgment_ref' => $borrowerAcknowledgmentRef,
            ]);

            $borrower = $application->user;
            $journalLines = [];
            $receivableCode = match ($product->code) {
                'microfinance' => '1110',
                'agricultural' => '1120',
                'relod' => '1130',
                default => '1110',
            };

            $journalLines[] = ['account_code' => $receivableCode, 'debit' => $calc['principal'], 'memo' => "Loan {$loanNo} principal"];
            $journalLines[] = ['account_code' => '1010', 'credit' => $calc['net_proceeds'], 'memo' => "Net proceeds released ({$borrowerAcknowledgmentRef})"];

            foreach ($calc['deductions'] as $ded) {
                $loan->deductions()->create($ded);

                if ($ded['deduction_type'] === 'loan_retention_cbu' && $ded['amount'] > 0) {
                    $this->capitalLedger->postCbuEntry(
                        member: $borrower,
                        amount: $ded['amount'],
                        entryType: 'loan_retention',
                        fiscalYear: (int) $releaseDate->format('Y'),
                        referenceType: Loan::class,
                        referenceId: $loan->id,
                        actor: $disburser,
                        remarks: "2% loan retention from {$loanNo}",
                    );
                    $journalLines[] = ['account_code' => '3020', 'credit' => $ded['amount'], 'memo' => 'Loan retention to CBU'];
                } elseif ($ded['deduction_type'] === 'savings_deduction' && $ded['amount'] > 0) {
                    $this->capitalLedger->postSavingsEntry(
                        member: $borrower,
                        amount: $ded['amount'],
                        entryType: 'loan_savings_deduction',
                        referenceType: Loan::class,
                        referenceId: $loan->id,
                        actor: $disburser,
                        remarks: "1% savings deduction from {$loanNo}",
                    );
                    $journalLines[] = ['account_code' => '2010', 'credit' => $ded['amount'], 'memo' => '1% savings deposit deduction'];
                } elseif ($ded['deduction_type'] === 'processing_fee' && $ded['amount'] > 0) {
                    $journalLines[] = ['account_code' => '4020', 'credit' => $ded['amount'], 'memo' => 'Loan processing fee'];
                } elseif ($ded['deduction_type'] === 'insurance_premium' && $ded['amount'] > 0) {
                    $journalLines[] = ['account_code' => '2020', 'credit' => $ded['amount'], 'memo' => 'Loan insurance premium'];
                } elseif ($ded['amount'] > 0) {
                    $journalLines[] = ['account_code' => '4010', 'credit' => $ded['amount'], 'memo' => $ded['label']];
                }
            }

            foreach ($calc['schedule'] as $row) {
                $loan->repaymentSchedules()->create([
                    'installment_no' => $row['installment_no'],
                    'due_date' => $row['due_date'],
                    'principal_due' => $row['principal_due'],
                    'interest_due' => $row['interest_due'],
                    'total_due' => $row['total_due'],
                    'status' => 'upcoming',
                ]);
            }

            if (ChartOfAccount::query()->where('account_code', $receivableCode)->exists()) {
                $this->journal->post(
                    description: "Loan disbursement {$loanNo} ({$product->name})",
                    lines: $journalLines,
                    actor: $disburser,
                    referenceType: Loan::class,
                    referenceId: $loan->id,
                    orNumber: $borrowerAcknowledgmentRef,
                    entryDate: $releaseDate,
                );
            }

            AuditLogger::record('loan.disbursed', $disburser, $loan, newValues: [
                'loan_no' => $loanNo,
                'principal' => $calc['principal'],
                'total_deductions' => $calc['total_deductions'],
                'net_proceeds' => $calc['net_proceeds'],
                'borrower_acknowledgment_ref' => $borrowerAcknowledgmentRef,
            ]);

            return $loan->load(['deductions', 'repaymentSchedules']);
        });
    }

    /**
     * [HARD] One past-due restructuring only per loan (all three products).
     */
    public function restructureLoan(
        Loan $loan,
        int $newTermMonths,
        string $reason,
        User $approver,
        float $accruedInterest = 0.0,
        float $accruedPenalty = 0.0,
    ): Restructuring {
        $maxAllowed = (int) ($loan->loanProduct?->max_restructurings ?? $this->policy->getInt('lending.max_restructurings_per_loan', 1));
        $existingCount = $loan->restructurings()->count();

        if ($existingCount >= $maxAllowed) {
            throw ValidationException::withMessages([
                'loan_id' => sprintf(
                    'Board Policy [HARD]: A loan may only be restructured %d time(s). A second restructuring of this loan is rejected.',
                    $maxAllowed
                ),
            ]);
        }

        if ($newTermMonths < 1) {
            throw ValidationException::withMessages([
                'new_term_months' => 'Restructured term must be at least 1 month.',
            ]);
        }

        return DB::transaction(function () use (
            $loan,
            $newTermMonths,
            $reason,
            $approver,
            $accruedInterest,
            $accruedPenalty,
            $existingCount
        ): Restructuring {
            $previousBalance = round((float) $loan->outstanding_balance, 2);
            $newPrincipal = round($previousBalance + $accruedInterest + $accruedPenalty, 2);

            $restructuring = Restructuring::query()->create([
                'loan_id' => $loan->id,
                'restructuring_no' => $existingCount + 1,
                'previous_balance' => $previousBalance,
                'accrued_interest' => round($accruedInterest, 2),
                'accrued_penalty' => round($accruedPenalty, 2),
                'new_principal' => $newPrincipal,
                'new_term_months' => $newTermMonths,
                'new_interest_rate' => (float) $loan->interest_rate,
                'reason' => $reason,
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'status' => 'approved',
            ]);

            // Supersede unpaid old installments and create new restructured schedule
            $loan->repaymentSchedules()
                ->whereNotIn('status', ['paid', 'superseded'])
                ->update(['status' => 'superseded']);

            $maxInstallmentNo = (int) $loan->repaymentSchedules()->max('installment_no');
            $monthlyRate = ((float) $loan->interest_rate) / 100.0;
            $remaining = $newPrincipal;
            $basePrincipal = round($newPrincipal / $newTermMonths, 2);

            for ($i = 1; $i <= $newTermMonths; $i++) {
                $pDue = $i === $newTermMonths ? round($remaining, 2) : $basePrincipal;
                $iDue = round($remaining * $monthlyRate, 2);
                $remaining = round(max(0.0, $remaining - $pDue), 2);

                LoanRepaymentSchedule::query()->create([
                    'loan_id' => $loan->id,
                    'restructuring_id' => $restructuring->id,
                    'installment_no' => $maxInstallmentNo + $i,
                    'due_date' => now()->addMonths($i)->toDateString(),
                    'principal_due' => $pDue,
                    'interest_due' => $iDue,
                    'total_due' => round($pDue + $iDue, 2),
                    'status' => 'upcoming',
                ]);
            }

            $loan->update([
                'status' => LoanStatus::Restructured,
                'outstanding_balance' => $newPrincipal,
                'restructuring_count' => $existingCount + 1,
                'maturity_date' => now()->addMonths($newTermMonths)->toDateString(),
            ]);

            AuditLogger::record('loan.restructured', $approver, $restructuring, newValues: [
                'loan_id' => $loan->id,
                'restructuring_no' => $existingCount + 1,
                'new_principal' => $newPrincipal,
                'new_term_months' => $newTermMonths,
            ]);

            return $restructuring;
        });
    }

    /**
     * Generate demand letters strictly sequentially: 1st -> 2nd -> 3rd.
     */
    public function generateDemandLetter(Loan $loan, string $level, User $actor, ?string $remarks = null): DemandLetter
    {
        $order = ['1st', '2nd', '3rd'];
        $idx = array_search($level, $order, true);

        if ($idx === false) {
            throw ValidationException::withMessages([
                'letter_level' => 'Demand letter level must be 1st, 2nd, or 3rd.',
            ]);
        }

        if ($idx > 0) {
            $previousLevel = $order[$idx - 1];
            if (! $loan->demandLetters()->where('letter_level', $previousLevel)->exists()) {
                throw ValidationException::withMessages([
                    'letter_level' => "Demand letters must be issued sequentially: generate the {$previousLevel} demand letter before the {$level}.",
                ]);
            }
        }

        $letter = $loan->demandLetters()->create([
            'letter_level' => $level,
            'reference_no' => 'DL-'.strtoupper($level).'-'.$loan->loan_no.'-'.strtoupper(substr(bin2hex(random_bytes(2)), 0, 4)),
            'overdue_amount' => (float) $loan->outstanding_balance,
            'generated_by' => $actor->id,
            'generated_at' => now(),
            'remarks' => $remarks,
        ]);

        AuditLogger::record('demand_letter.generated', $actor, $letter, newValues: [
            'loan_id' => $loan->id,
            'letter_level' => $level,
        ]);

        return $letter;
    }

    /**
     * [HARD] Lawsuit / legal action status CANNOT be set until 1st, 2nd, AND 3rd demand letters have been generated.
     */
    public function escalateToLawsuit(Loan $loan, User $actor, ?string $remarks = null): Loan
    {
        $issuedLevels = $loan->demandLetters()->pluck('letter_level')->unique()->all();
        $required = ['1st', '2nd', '3rd'];
        $missing = array_values(array_diff($required, $issuedLevels));

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'status' => sprintf(
                    'Board Policy [HARD]: Lawsuit status cannot be set until all three notices of collection (1st, 2nd, and 3rd demand letters) have been generated. Missing: %s.',
                    implode(', ', $missing)
                ),
            ]);
        }

        $loan->update([
            'status' => LoanStatus::LegalAction,
            'legal_action_started_at' => now(),
        ]);

        AuditLogger::record('loan.escalated_to_lawsuit', $actor, $loan, newValues: [
            'status' => LoanStatus::LegalAction->value,
            'remarks' => $remarks,
        ]);

        return $loan->fresh();
    }

    /**
     * Mark loan defaulted and demote borrower's credit standing (requires rehabilitation to restart at Cycle 1).
     */
    public function markDefaultedAndDemote(Loan $loan, User $actor): Loan
    {
        $loan->update([
            'status' => LoanStatus::Defaulted,
            'rehabilitation_required' => true,
        ]);

        if ($loan->user?->memberProfile) {
            $loan->user->memberProfile->update([
                'credit_standing' => 'demoted',
            ]);
        }

        AuditLogger::record('loan.defaulted_borrower_demoted', $actor, $loan);

        return $loan->fresh();
    }

    /**
     * Rehabilitate a demoted borrower ONLY after all past-due/defaulted loans are settled in full.
     * Resets cycle to Cycle 1 while preserving full historical loan records for XGBoost features.
     */
    public function rehabilitateBorrower(User $borrower, User $approver, string $notes): MemberProfile
    {
        $hasUnsettled = Loan::query()
            ->where('user_id', $borrower->id)
            ->whereIn('status', [
                LoanStatus::Overdue->value,
                LoanStatus::PastDue->value,
                LoanStatus::Defaulted->value,
                LoanStatus::LegalAction->value,
            ])
            ->exists();

        if ($hasUnsettled) {
            throw ValidationException::withMessages([
                'user_id' => 'Borrower cannot be rehabilitated until all past-due or defaulted loans are settled in full.',
            ]);
        }

        $profile = $borrower->memberProfile;
        if (! $profile) {
            throw ValidationException::withMessages([
                'user_id' => 'Member profile not found.',
            ]);
        }

        $profile->update([
            'credit_standing' => 'rehabilitated',
            'current_loan_cycle' => 0,
            'rehabilitated_at' => now(),
        ]);

        AuditLogger::record('member.rehabilitated_reset_cycle_1', $approver, $profile, newValues: [
            'notes' => $notes,
        ]);

        return $profile->fresh();
    }
}
