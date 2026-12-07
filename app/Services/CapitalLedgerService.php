<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\BoardResolution;
use App\Models\CbuLedger;
use App\Models\ChartOfAccount;
use App\Models\SavingsLedger;
use App\Models\ShareCertificate;
use App\Models\SharePayment;
use App\Models\ShareSubscription;
use App\Models\ShareTransferBook;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CapitalLedgerService
{
    public function __construct(
        private readonly PolicyService $policy,
        private readonly JournalPostingService $journal,
        private readonly MembershipRuleService $membershipRules,
    ) {}

    /**
     * Create a share capital subscription with [HARD] minimum shares and 10% ownership cap enforcement.
     */
    public function createSubscription(
        User $member,
        int $sharesSubscribed,
        string $paymentMode = 'annual',
        bool $isInitial = true,
        string $shareClass = 'common',
        ?int $pledgeYear = null,
        ?User $actor = null,
    ): ShareSubscription {
        if ($shareClass !== 'common' && ! $this->policy->getBool('capital.allow_preferred_shares', false)) {
            throw ValidationException::withMessages([
                'share_class' => 'Amended Articles [HARD]: Only common shares are authorized unless preferred shares are enabled by Board policy.',
            ]);
        }

        $parValue = $this->policy->getFloat('org.share_par_value', 500.00);
        $minInitialShares = $this->policy->getInt('membership.min_shares_subscribed', 4);
        $hasPriorSubscription = ShareSubscription::query()
            ->where('user_id', $member->id)
            ->where('status', '!=', 'cancelled')
            ->exists();

        if (($isInitial || ! $hasPriorSubscription) && $sharesSubscribed < $minInitialShares) {
            throw ValidationException::withMessages([
                'shares_subscribed' => sprintf(
                    'Bylaws [HARD]: Minimum share capital subscription is %d shares (₱%s at ₱%s par value).',
                    $minInitialShares,
                    number_format($minInitialShares * $parValue, 2),
                    number_format($parValue, 2)
                ),
            ]);
        }

        if ($sharesSubscribed < 1) {
            throw ValidationException::withMessages([
                'shares_subscribed' => 'Subscribed shares must be at least 1 share.',
            ]);
        }

        // [HARD, with legacy flag] No member may hold more than 10% of total subscribed share capital.
        $maxOwnershipPct = $this->policy->getFloat('membership.max_share_ownership_pct', 10.00);
        $isLegacyExempt = (bool) ($member->memberProfile?->is_legacy_cap_exempt ?? false);

        $existingCooperativeShares = (int) ShareSubscription::query()
            ->where('status', '!=', 'cancelled')
            ->sum('shares_subscribed');

        if ($existingCooperativeShares > 0 && ! $isLegacyExempt) {
            $memberCurrentShares = (int) ShareSubscription::query()
                ->where('user_id', $member->id)
                ->where('status', '!=', 'cancelled')
                ->sum('shares_subscribed');

            $newMemberShares = $memberCurrentShares + $sharesSubscribed;
            $newTotalShares = $existingCooperativeShares + $sharesSubscribed;
            $ownershipPct = ($newMemberShares / $newTotalShares) * 100.0;

            if ($ownershipPct > $maxOwnershipPct) {
                throw ValidationException::withMessages([
                    'shares_subscribed' => sprintf(
                        'Bylaws [HARD]: Subscription would raise member ownership to %.2f%%, exceeding the %.2f%% maximum cap of total subscribed share capital.',
                        $ownershipPct,
                        $maxOwnershipPct
                    ),
                ]);
            }
        }

        $totalAmount = round($sharesSubscribed * $parValue, 2);
        $buildupYears = $this->policy->getInt('membership.subscription_buildup_years', 2);
        $year = $pledgeYear ?? (int) now()->format('Y');

        $subscription = ShareSubscription::query()->create([
            'user_id' => $member->id,
            'subscription_no' => 'SUB-'.now()->format('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 5)),
            'share_class' => $shareClass,
            'shares_subscribed' => $sharesSubscribed,
            'par_value' => $parValue,
            'total_subscribed_amount' => $totalAmount,
            'paid_amount' => 0.00,
            'payment_mode' => $paymentMode,
            'pledge_year' => $year,
            'is_initial_subscription' => $isInitial || ! $hasPriorSubscription,
            'buildup_due_date' => ($isInitial || ! $hasPriorSubscription)
                ? now()->addYears($buildupYears)->toDateString()
                : now()->endOfYear()->toDateString(),
            'board_resolution_ref' => 'BR No. 029, Series of 2026',
            'status' => 'active',
        ]);

        AuditLogger::record('share_subscription.created', $actor ?? $member, $subscription, newValues: [
            'shares_subscribed' => $sharesSubscribed,
            'total_subscribed_amount' => $totalAmount,
            'payment_mode' => $paymentMode,
        ]);

        return $subscription;
    }

    /**
     * Append-only share subscription payment; marks subscription fully_paid once paid >= total_subscribed_amount.
     */
    public function recordSharePayment(
        ShareSubscription $subscription,
        float $amount,
        string $orNumber,
        ?User $actor = null,
        ?string $notes = null,
        ?CarbonInterface $paymentDate = null,
    ): SharePayment {
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Share payment amount must be greater than zero.',
            ]);
        }

        return DB::transaction(function () use ($subscription, $amount, $orNumber, $actor, $notes, $paymentDate): SharePayment {
            $payment = SharePayment::query()->create([
                'share_subscription_id' => $subscription->id,
                'user_id' => $subscription->user_id,
                'entry_type' => 'payment',
                'amount' => round($amount, 2),
                'or_number' => $orNumber,
                'payment_date' => ($paymentDate ?? now())->toDateString(),
                'recorded_by' => $actor?->id,
                'notes' => $notes,
            ]);

            $newPaid = round((float) $subscription->paid_amount + $amount, 2);
            $isFullyPaid = $newPaid >= (float) $subscription->total_subscribed_amount;

            $subscription->update([
                'paid_amount' => $newPaid,
                'status' => $isFullyPaid ? 'fully_paid' : 'active',
                'completed_at' => $isFullyPaid ? now() : $subscription->completed_at,
            ]);

            $member = $subscription->user;
            if ($member->memberProfile) {
                $member->memberProfile->increment('share_capital_balance', round($amount, 2));
            }

            if (ChartOfAccount::query()->where('account_code', '1010')->exists()
                && ChartOfAccount::query()->where('account_code', '3010')->exists()) {
                $this->journal->post(
                    description: "Share capital payment for {$subscription->subscription_no}",
                    lines: [
                        ['account_code' => '1010', 'debit' => round($amount, 2), 'memo' => 'Cash share payment'],
                        ['account_code' => '3010', 'credit' => round($amount, 2), 'memo' => 'Paid-up common share capital'],
                    ],
                    actor: $actor,
                    referenceType: SharePayment::class,
                    referenceId: $payment->id,
                    orNumber: $orNumber,
                    entryDate: $paymentDate,
                );
            }

            AuditLogger::record('share_payment.recorded', $actor, $payment, newValues: [
                'subscription_id' => $subscription->id,
                'amount' => round($amount, 2),
                'or_number' => $orNumber,
            ]);

            return $payment;
        });
    }

    /**
     * [HARD] Share Capital Certificate is issued ONLY when the subscription is fully paid
     * (or meets configurable Board paid-share threshold, default 100%).
     */
    public function issueShareCertificate(
        ShareSubscription $subscription,
        User $chairperson,
        User $secretary,
        ?User $actor = null,
        ?CarbonInterface $issuedAt = null,
    ): ShareCertificate {
        $thresholdPct = $this->policy->getFloat('capital.certificate_paid_threshold_pct', 100.00);
        $paidPct = $subscription->paidPercentage();

        if ($paidPct < $thresholdPct) {
            throw ValidationException::withMessages([
                'share_subscription_id' => sprintf(
                    'Bylaws [HARD]: A Share Capital Certificate cannot be issued for a partially paid subscription (%.2f%% paid; %.2f%% required).',
                    $paidPct,
                    $thresholdPct
                ),
            ]);
        }

        $serialNo = 'SCC-'.now()->format('Y').'-'.strtoupper(substr(bin2hex(random_bytes(4)), 0, 7));

        $certificate = ShareCertificate::query()->create([
            'share_subscription_id' => $subscription->id,
            'user_id' => $subscription->user_id,
            'certificate_number' => $serialNo,
            'share_class' => $subscription->share_class,
            'shares_count' => $subscription->shares_subscribed,
            'par_value' => $subscription->par_value,
            'total_amount' => $subscription->total_subscribed_amount,
            'issued_by' => $actor?->id ?? $secretary->id,
            'chairperson_id' => $chairperson->id,
            'secretary_id' => $secretary->id,
            'issued_at' => $issuedAt ?? now(),
            'status' => 'active',
        ]);

        AuditLogger::record('share_certificate.issued', $actor ?? $secretary, $certificate, newValues: [
            'certificate_number' => $serialNo,
            'shares_count' => $subscription->shares_subscribed,
            'chairperson_id' => $chairperson->id,
            'secretary_id' => $secretary->id,
        ]);

        return $certificate;
    }

    /**
     * Replace a lost certificate only after a sworn affidavit is uploaded/recorded.
     */
    public function replaceLostCertificate(
        ShareCertificate $lostCertificate,
        string $swornAffidavitPath,
        User $chairperson,
        User $secretary,
        User $actor,
    ): ShareCertificate {
        if (trim($swornAffidavitPath) === '') {
            throw ValidationException::withMessages([
                'lost_affidavit_path' => 'Bylaws [HARD]: Replacing a lost Share Capital Certificate requires a sworn affidavit.',
            ]);
        }

        return DB::transaction(function () use ($lostCertificate, $swornAffidavitPath, $chairperson, $secretary, $actor): ShareCertificate {
            $lostCertificate->update([
                'status' => 'replaced_lost',
                'lost_affidavit_path' => $swornAffidavitPath,
            ]);

            $replacement = ShareCertificate::query()->create([
                'share_subscription_id' => $lostCertificate->share_subscription_id,
                'user_id' => $lostCertificate->user_id,
                'certificate_number' => 'SCC-'.now()->format('Y').'-R'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)),
                'share_class' => $lostCertificate->share_class,
                'shares_count' => $lostCertificate->shares_count,
                'par_value' => $lostCertificate->par_value,
                'total_amount' => $lostCertificate->total_amount,
                'issued_by' => $actor->id,
                'chairperson_id' => $chairperson->id,
                'secretary_id' => $secretary->id,
                'issued_at' => now(),
                'status' => 'active',
                'replaces_certificate_id' => $lostCertificate->id,
            ]);

            AuditLogger::record('share_certificate.replaced_lost', $actor, $replacement, newValues: [
                'replaces_certificate_id' => $lostCertificate->id,
                'lost_affidavit_path' => $swornAffidavitPath,
            ]);

            return $replacement;
        });
    }

    /**
     * [HARD] Share Transfer Book:
     * Requires >= 1 year holding period, eligible transferee (or cooperative), and Board Resolution approval.
     * Surrenders old certificate and issues new certificate.
     */
    public function transferShareCertificate(
        ShareCertificate $certificate,
        ?User $transferee,
        bool $toCooperative,
        BoardResolution $boardResolution,
        User $chairperson,
        User $secretary,
        User $actor,
        ?CarbonInterface $transferDate = null,
    ): ShareTransferBook {
        if ($certificate->status !== 'active') {
            throw ValidationException::withMessages([
                'share_certificate_id' => 'Only an active Share Capital Certificate may be transferred.',
            ]);
        }

        $effectiveDate = $transferDate ?? now();
        $minHoldingYears = $this->policy->getInt('capital.share_transfer_min_holding_years', 1);
        $requiredDate = $certificate->issued_at->copy()->addYears($minHoldingYears);

        if ($effectiveDate->lt($requiredDate)) {
            throw ValidationException::withMessages([
                'share_certificate_id' => sprintf(
                    'Bylaws [HARD]: Shares must be held for at least %d year(s) before transfer (eligible on %s).',
                    $minHoldingYears,
                    $requiredDate->toDateString()
                ),
            ]);
        }

        if (! $toCooperative) {
            if (! $transferee) {
                throw ValidationException::withMessages([
                    'to_user_id' => 'A transferee user or transfer-to-cooperative flag is required.',
                ]);
            }

            // Transferee must either be an active member or pass membership eligibility checks
            $isActiveMember = $transferee->role === UserRole::Member && $transferee->account_status === AccountStatus::Active;
            if (! $isActiveMember) {
                $pds = $transferee->personalDataSheet;
                if (! $pds) {
                    throw ValidationException::withMessages([
                        'to_user_id' => 'Bylaws [HARD]: Transferee must be an eligible individual (Filipino, legal age, Davao del Sur resident) or an active SADACO member.',
                    ]);
                }

                $this->membershipRules->validateApplicantEligibility([
                    'citizenship' => $pds->citizenship,
                    'birth_date' => $pds->birth_date?->toDateString(),
                    'has_capacity_to_contract' => $pds->has_capacity_to_contract,
                    'province' => $pds->province,
                ]);
            }
        }

        $transferFee = $this->policy->getFloat('capital.share_transfer_fee', 50.00);

        return DB::transaction(function () use (
            $certificate,
            $transferee,
            $toCooperative,
            $boardResolution,
            $chairperson,
            $secretary,
            $actor,
            $effectiveDate,
            $transferFee
        ): ShareTransferBook {
            // Surrender old certificate
            $certificate->update(['status' => 'surrendered']);

            $newCertificate = null;
            if (! $toCooperative && $transferee) {
                $newCertificate = ShareCertificate::query()->create([
                    'share_subscription_id' => $certificate->share_subscription_id,
                    'user_id' => $transferee->id,
                    'certificate_number' => 'SCC-'.now()->format('Y').'-T'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)),
                    'share_class' => $certificate->share_class,
                    'shares_count' => $certificate->shares_count,
                    'par_value' => $certificate->par_value,
                    'total_amount' => $certificate->total_amount,
                    'issued_by' => $actor->id,
                    'chairperson_id' => $chairperson->id,
                    'secretary_id' => $secretary->id,
                    'issued_at' => $effectiveDate,
                    'status' => 'active',
                ]);
            }

            $transfer = ShareTransferBook::query()->create([
                'share_certificate_id' => $certificate->id,
                'from_user_id' => $certificate->user_id,
                'to_user_id' => $toCooperative ? null : $transferee?->id,
                'to_cooperative' => $toCooperative,
                'shares_transferred' => $certificate->shares_count,
                'transfer_amount' => $certificate->total_amount,
                'transfer_fee' => $transferFee,
                'board_resolution_id' => $boardResolution->id,
                'new_certificate_id' => $newCertificate?->id,
                'status' => 'completed',
                'transferred_at' => $effectiveDate,
                'recorded_by' => $actor->id,
            ]);

            if ($certificate->user?->memberProfile) {
                $certificate->user->memberProfile->decrement('share_capital_balance', (float) $certificate->total_amount);
            }
            if (! $toCooperative && $transferee?->memberProfile) {
                $transferee->memberProfile->increment('share_capital_balance', (float) $certificate->total_amount);
            }

            AuditLogger::record('share_transfer.completed', $actor, $transfer, newValues: [
                'from_user_id' => $certificate->user_id,
                'to_user_id' => $transferee?->id,
                'to_cooperative' => $toCooperative,
                'board_resolution_no' => $boardResolution->resolution_no,
                'new_certificate_id' => $newCertificate?->id,
            ]);

            return $transfer;
        });
    }

    /**
     * Append-only CBU ledger posting (cash contribution, 2% loan retention, 50% ISC/patronage credit).
     */
    public function postCbuEntry(
        User $member,
        float $amount,
        string $entryType,
        ?int $fiscalYear = null,
        ?string $orNumber = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?User $actor = null,
        ?string $remarks = null,
        ?int $reversesId = null,
    ): CbuLedger {
        $year = $fiscalYear ?? (int) now()->format('Y');

        return DB::transaction(function () use (
            $member,
            $amount,
            $entryType,
            $year,
            $orNumber,
            $referenceType,
            $referenceId,
            $actor,
            $remarks,
            $reversesId
        ): CbuLedger {
            $latestBalance = (float) (CbuLedger::query()
                ->where('user_id', $member->id)
                ->latest('id')
                ->value('running_balance') ?? ($member->memberProfile?->cbu_balance ?? 0));

            $delta = $entryType === 'reversal' ? -abs($amount) : round($amount, 2);
            $newBalance = round($latestBalance + $delta, 2);

            $entry = CbuLedger::query()->create([
                'user_id' => $member->id,
                'fiscal_year' => $year,
                'entry_type' => $entryType,
                'reverses_id' => $reversesId,
                'amount' => $delta,
                'running_balance' => $newBalance,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'or_number' => $orNumber,
                'posted_by' => $actor?->id,
                'posted_at' => now(),
                'remarks' => $remarks,
            ]);

            if ($member->memberProfile) {
                $member->memberProfile->update(['cbu_balance' => $newBalance]);
            }

            return $entry;
        });
    }

    /**
     * [HARD] Continuous Capital Build-Up (CBU) shortfall tracker per member per year:
     * Requires >= ₱1,000/year AND >= 50% of annual ISC + patronage refund.
     *
     * @return array{
     *     fiscal_year: int,
     *     required_annual_cbu: float,
     *     actual_annual_cbu: float,
     *     shortfall_amount: float,
     *     has_shortfall: bool
     * }
     */
    public function evaluateAnnualCbuStatus(User $member, int $fiscalYear, float $annualIscAndPatronage = 0.0): array
    {
        $minAnnual = $this->policy->getFloat('capital.min_annual_subscription', 1000.00);
        $minPct = $this->policy->getFloat('capital.min_isc_patronage_cbu_pct', 50.00);

        $required = round($minAnnual + ($annualIscAndPatronage * ($minPct / 100.0)), 2);
        $actual = round((float) CbuLedger::query()
            ->where('user_id', $member->id)
            ->where('fiscal_year', $fiscalYear)
            ->sum('amount'), 2);

        $shortfall = round(max(0.0, $required - $actual), 2);

        return [
            'fiscal_year' => $fiscalYear,
            'required_annual_cbu' => $required,
            'actual_annual_cbu' => $actual,
            'shortfall_amount' => $shortfall,
            'has_shortfall' => $shortfall > 0.0,
        ];
    }

    /**
     * Append-only Savings ledger posting. Withdrawals require Credit Committee approval.
     */
    public function postSavingsEntry(
        User $member,
        float $amount,
        string $entryType,
        ?string $orNumber = null,
        ?User $creditCommitteeApprover = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?User $actor = null,
        ?string $remarks = null,
        ?int $reversesId = null,
    ): SavingsLedger {
        if ($entryType === 'withdrawal') {
            if (! $creditCommitteeApprover || ! $creditCommitteeApprover->isCreditCommitteeMember()) {
                throw ValidationException::withMessages([
                    'credit_committee_approved_by' => 'Bylaws [HARD]: Deposit withdrawals require approval by an active Credit Committee member.',
                ]);
            }
        }

        return DB::transaction(function () use (
            $member,
            $amount,
            $entryType,
            $orNumber,
            $creditCommitteeApprover,
            $referenceType,
            $referenceId,
            $actor,
            $remarks,
            $reversesId
        ): SavingsLedger {
            $latestBalance = (float) (SavingsLedger::query()
                ->where('user_id', $member->id)
                ->latest('id')
                ->value('running_balance') ?? ($member->memberProfile?->savings_balance ?? 0));

            $delta = in_array($entryType, ['withdrawal', 'reversal'], true) ? -abs($amount) : round($amount, 2);
            $newBalance = round($latestBalance + $delta, 2);

            if ($newBalance < 0) {
                throw ValidationException::withMessages([
                    'amount' => sprintf(
                        'Insufficient savings balance (available: ₱%s).',
                        number_format($latestBalance, 2)
                    ),
                ]);
            }

            $entry = SavingsLedger::query()->create([
                'user_id' => $member->id,
                'entry_type' => $entryType,
                'reverses_id' => $reversesId,
                'amount' => $delta,
                'running_balance' => $newBalance,
                'or_number' => $orNumber,
                'credit_committee_approved_by' => $creditCommitteeApprover?->id,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'posted_by' => $actor?->id,
                'posted_at' => now(),
                'remarks' => $remarks,
            ]);

            if ($member->memberProfile) {
                $member->memberProfile->update(['savings_balance' => $newBalance]);
            }

            return $entry;
        });
    }
}
