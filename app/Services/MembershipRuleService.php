<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\LoanStatus;
use App\Enums\MembershipApplicationStatus;
use App\Enums\UserRole;
use App\Models\BoardResolution;
use App\Models\ChartOfAccount;
use App\Models\Loan;
use App\Models\LoanRepaymentSchedule;
use App\Models\MemberProfile;
use App\Models\MembershipApplication;
use App\Models\MembershipTermination;
use App\Models\PersonalDataSheet;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class MembershipRuleService
{
    public function __construct(
        private readonly PolicyService $policy,
        private readonly JournalPostingService $journal,
    ) {}

    /**
     * [HARD] Bylaws Eligibility Check:
     * Natural person, Filipino citizen, legal age (>= 18), capacity to contract, resident of Davao del Sur.
     *
     * @param  array<string, mixed>  $pdsData
     */
    public function validateApplicantEligibility(array $pdsData): void
    {
        $errors = [];

        $citizenship = trim((string) ($pdsData['citizenship'] ?? ''));
        if (strcasecmp($citizenship, 'Filipino') !== 0) {
            $errors['citizenship'] = 'Bylaws [HARD]: Only Filipino citizens are eligible for SADACO regular membership.';
        }

        $birthDateRaw = $pdsData['birth_date'] ?? null;
        if (! $birthDateRaw) {
            $errors['birth_date'] = 'Bylaws [HARD]: Birth date is required to verify legal age.';
        } else {
            $age = Carbon::parse($birthDateRaw)->age;
            if ($age < 18) {
                $errors['birth_date'] = 'Bylaws [HARD]: Applicant must be of legal age (at least 18 years old).';
            }
        }

        $hasCapacity = filter_var($pdsData['has_capacity_to_contract'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if (! $hasCapacity) {
            $errors['has_capacity_to_contract'] = 'Bylaws [HARD]: Applicant must have legal capacity to contract.';
        }

        $areaOfOperation = (string) $this->policy->get('org.area_of_operation', 'Davao del Sur');
        $province = trim((string) ($pdsData['province'] ?? ''));
        if (strcasecmp($province, $areaOfOperation) !== 0) {
            $errors['province'] = "Bylaws [HARD]: Common bond is residential; applicant must reside in {$areaOfOperation}.";
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Submit membership application with [HARD] eligibility, ₱200 fee, min 4 shares subscribed, and encrypted PDS.
     *
     * @param  array<string, mixed>  $pdsData
     * @param  list<array{full_name: string, age: int, relationship: string}>  $dependents
     */
    public function submitApplication(
        User $applicant,
        array $pdsData,
        float $membershipFeePaid,
        int $initialSharesSubscribed,
        string $orNumber,
        array $dependents = [],
        ?User $actor = null,
    ): MembershipApplication {
        $this->validateApplicantEligibility($pdsData);

        $requiredFee = $this->policy->getFloat('membership.fee', 200.00);
        if ($membershipFeePaid < $requiredFee) {
            throw ValidationException::withMessages([
                'membership_fee_paid' => sprintf(
                    'Bylaws [HARD]: The ₱%s membership fee must accompany the application.',
                    number_format($requiredFee, 2)
                ),
            ]);
        }

        $minShares = $this->policy->getInt('membership.min_shares_subscribed', 4);
        if ($initialSharesSubscribed < $minShares) {
            throw ValidationException::withMessages([
                'initial_shares_subscribed' => sprintf(
                    'Bylaws [HARD]: Minimum share capital subscription is %d shares (₱%s).',
                    $minShares,
                    number_format($minShares * $this->policy->getFloat('org.share_par_value', 500.00), 2)
                ),
            ]);
        }

        $decisionDays = $this->policy->getInt('membership.board_decision_days', 30);

        return DB::transaction(function () use (
            $applicant,
            $pdsData,
            $membershipFeePaid,
            $initialSharesSubscribed,
            $orNumber,
            $dependents,
            $decisionDays,
            $actor
        ): MembershipApplication {
            $pds = PersonalDataSheet::query()->updateOrCreate(
                ['user_id' => $applicant->id],
                [
                    'first_name' => $pdsData['first_name'],
                    'middle_name' => $pdsData['middle_name'] ?? null,
                    'last_name' => $pdsData['last_name'],
                    'civil_status' => $pdsData['civil_status'] ?? null,
                    'present_address' => $pdsData['present_address'],
                    'barangay' => $pdsData['barangay'] ?? null,
                    'city_municipality' => $pdsData['city_municipality'] ?? null,
                    'province' => $pdsData['province'],
                    'birth_place' => $pdsData['birth_place'] ?? null,
                    'birth_date' => $pdsData['birth_date'],
                    'citizenship' => $pdsData['citizenship'] ?? 'Filipino',
                    'has_capacity_to_contract' => true,
                    'contact_no' => $pdsData['contact_no'] ?? $applicant->phone,
                    'educational_attainment' => $pdsData['educational_attainment'] ?? null,
                    'occupation' => $pdsData['occupation'] ?? null,
                    'rsbsa_no' => $pdsData['rsbsa_no'] ?? null,
                    'tin' => $pdsData['tin'] ?? null,
                    'gov_id_type' => $pdsData['gov_id_type'] ?? null,
                    'gov_id_number' => $pdsData['gov_id_number'] ?? null,
                    'pmes_date' => $pdsData['pmes_date'] ?? null,
                    'land_area_ha' => $pdsData['land_area_ha'] ?? 0,
                    'land_tenure' => $pdsData['land_tenure'] ?? null,
                    'monthly_salary' => $pdsData['monthly_salary'] ?? 0,
                    'annual_salary' => $pdsData['annual_salary'] ?? 0,
                    'other_income_source' => $pdsData['other_income_source'] ?? null,
                    'monthly_income' => $pdsData['monthly_income'] ?? 0,
                    'nearest_relative_name' => $pdsData['nearest_relative_name'] ?? null,
                    'nearest_relative_relationship' => $pdsData['nearest_relative_relationship'] ?? null,
                    'id_photo_path' => $pdsData['id_photo_path'] ?? null,
                ]
            );

            $pds->dependents()->delete();
            foreach ($dependents as $dep) {
                $pds->dependents()->create([
                    'full_name' => $dep['full_name'],
                    'age' => (int) $dep['age'],
                    'relationship' => $dep['relationship'],
                ]);
            }

            $applicationNo = 'MEM-'.now()->format('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

            $application = MembershipApplication::query()->create([
                'user_id' => $applicant->id,
                'application_no' => $applicationNo,
                'status' => MembershipApplicationStatus::Submitted,
                'birth_date' => $pdsData['birth_date'],
                'civil_status' => $pdsData['civil_status'] ?? null,
                'address' => $pdsData['present_address'],
                'barangay' => $pdsData['barangay'] ?? null,
                'occupation' => $pdsData['occupation'] ?? null,
                'land_tenure' => $pdsData['land_tenure'] ?? null,
                'farm_size_ha' => $pdsData['land_area_ha'] ?? 0,
                'monthly_income' => $pdsData['monthly_income'] ?? 0,
                'membership_fee_paid' => $membershipFeePaid,
                'membership_fee_or_no' => $orNumber,
                'initial_shares_subscribed' => $initialSharesSubscribed,
                'decision_due_at' => now()->addDays($decisionDays)->toDateString(),
            ]);

            if (ChartOfAccount::query()->where('account_code', '1010')->exists()
                && ChartOfAccount::query()->where('account_code', '4040')->exists()) {
                $this->journal->post(
                    description: "Membership fee received for {$application->application_no}",
                    lines: [
                        ['account_code' => '1010', 'debit' => $membershipFeePaid, 'memo' => 'Membership application fee'],
                        ['account_code' => '4040', 'credit' => $membershipFeePaid, 'memo' => 'Membership fee income'],
                    ],
                    actor: $actor ?? $applicant,
                    referenceType: MembershipApplication::class,
                    referenceId: $application->id,
                    orNumber: $orNumber,
                );
            }

            AuditLogger::record('membership_application.submitted', $actor ?? $applicant, $application, newValues: [
                'application_no' => $applicationNo,
                'membership_fee_paid' => $membershipFeePaid,
                'initial_shares_subscribed' => $initialSharesSubscribed,
            ]);

            return $application;
        });
    }

    public function recommendByGeneralManager(MembershipApplication $application, User $gm): MembershipApplication
    {
        if (! in_array($application->status, [
            MembershipApplicationStatus::PmesCompleted,
            MembershipApplicationStatus::PaymentVerified,
            MembershipApplicationStatus::DocumentsVerified,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => 'General Manager recommendation requires verified documents and PMES completion first.',
            ]);
        }

        if ($application->user_id === $gm->id) {
            throw ValidationException::withMessages([
                'gm' => 'Separation of duties: An applicant cannot recommend their own membership application.',
            ]);
        }

        $application->update([
            'status' => MembershipApplicationStatus::GmRecommended,
            'gm_recommended_by' => $gm->id,
            'gm_recommended_at' => now(),
        ]);

        AuditLogger::record('membership_application.gm_recommended', $gm, $application);

        return $application->fresh();
    }

    /**
     * [HARD] Board approves membership with Resolution No., meeting date, Secretary attestation,
     * and verified minimum paid-up share capital (at least 1 share = ₱500).
     */
    public function approveByBoard(
        MembershipApplication $application,
        BoardResolution $resolution,
        float $initialShareCapitalPaid,
        User $boardChair,
        User $secretary,
        string $orNumber,
    ): MembershipApplication {
        $parValue = $this->policy->getFloat('org.share_par_value', 500.00);
        $minSharesSubscribed = $this->policy->getInt('membership.min_shares_subscribed', 4);
        $minSharesPaid = $this->policy->getInt('membership.min_shares_paid_on_approval', 1);
        $minPaidAmount = round($minSharesPaid * $parValue, 2);

        if ($application->initial_shares_subscribed < $minSharesSubscribed) {
            throw ValidationException::withMessages([
                'initial_shares_subscribed' => "Bylaws [HARD]: Applicant must subscribe at least {$minSharesSubscribed} shares.",
            ]);
        }

        if ($initialShareCapitalPaid < $minPaidAmount) {
            throw ValidationException::withMessages([
                'initial_share_capital_paid' => sprintf(
                    'Bylaws [HARD]: At least %d share (₱%s) must be paid upon membership approval.',
                    $minSharesPaid,
                    number_format($minPaidAmount, 2)
                ),
            ]);
        }

        return DB::transaction(function () use (
            $application,
            $resolution,
            $initialShareCapitalPaid,
            $parValue,
            $boardChair,
            $secretary,
            $orNumber
        ): MembershipApplication {
            $sharesPaidCount = (int) floor($initialShareCapitalPaid / max(1.0, $parValue));

            $application->update([
                'status' => MembershipApplicationStatus::Approved,
                'initial_share_capital_paid' => $initialShareCapitalPaid,
                'initial_shares_paid' => $sharesPaidCount,
                'or_number' => $orNumber,
                'payment_verified_at' => now(),
                'board_resolution_id' => $resolution->id,
                'secretary_attested_by' => $secretary->id,
                'board_chair_approved_by' => $boardChair->id,
                'approved_by' => $boardChair->id,
                'approved_at' => now(),
            ]);

            $applicant = $application->user;
            $applicant->update([
                'role' => UserRole::Member,
                'account_status' => AccountStatus::Active,
                'approved_by' => $boardChair->id,
                'approved_at' => now(),
            ]);

            $pds = $applicant->personalDataSheet;
            MemberProfile::query()->updateOrCreate(
                ['user_id' => $applicant->id],
                [
                    'member_code' => $applicant->memberProfile?->member_code ?? ('SAD-'.now()->format('Y').'-'.str_pad((string) $applicant->id, 5, '0', STR_PAD_LEFT)),
                    'birth_date' => $pds?->birth_date ?? $application->birth_date,
                    'civil_status' => $pds?->civil_status ?? $application->civil_status,
                    'address' => $pds?->present_address ?? $application->address,
                    'barangay' => $pds?->barangay ?? $application->barangay,
                    'occupation' => $pds?->occupation ?? $application->occupation,
                    'land_tenure' => $pds?->land_tenure ?? $application->land_tenure,
                    'farm_size_ha' => $pds?->land_area_ha ?? $application->farm_size_ha,
                    'monthly_income' => $pds?->monthly_income ?? $application->monthly_income,
                    'share_capital_balance' => $initialShareCapitalPaid,
                    'joined_at' => now(),
                    'membership_approved_at' => now(),
                    'continuing_education_completed_at' => now(),
                    'patronage_compliant' => true,
                ]
            );

            AuditLogger::record('membership_application.board_approved', $boardChair, $application, newValues: [
                'board_resolution_no' => $resolution->resolution_no,
                'meeting_date' => $resolution->meeting_date?->toDateString(),
                'initial_share_capital_paid' => $initialShareCapitalPaid,
                'secretary_attested_by' => $secretary->id,
            ]);

            return $application->fresh();
        });
    }

    /**
     * [HARD] Reject membership application and refund the ₱200 membership fee.
     */
    public function rejectByBoard(
        MembershipApplication $application,
        BoardResolution $resolution,
        string $reason,
        User $actor,
        ?string $refundOrNo = null,
    ): MembershipApplication {
        return DB::transaction(function () use ($application, $resolution, $reason, $actor, $refundOrNo): MembershipApplication {
            $refundAmount = (float) $application->membership_fee_paid;

            $application->update([
                'status' => MembershipApplicationStatus::Rejected,
                'board_resolution_id' => $resolution->id,
                'rejection_reason' => $reason,
                'membership_fee_refunded_at' => $refundAmount > 0 ? now() : null,
                'membership_fee_refund_or_no' => $refundOrNo,
                'reviewed_by' => $actor->id,
            ]);

            if ($refundAmount > 0
                && ChartOfAccount::query()->where('account_code', '4040')->exists()
                && ChartOfAccount::query()->where('account_code', '1010')->exists()) {
                $this->journal->post(
                    description: "Membership fee refund for rejected application {$application->application_no}",
                    lines: [
                        ['account_code' => '4040', 'debit' => $refundAmount, 'memo' => 'Refund of membership fee per Bylaws'],
                        ['account_code' => '1010', 'credit' => $refundAmount, 'memo' => 'Cash refunded to applicant'],
                    ],
                    actor: $actor,
                    referenceType: MembershipApplication::class,
                    referenceId: $application->id,
                    orNumber: $refundOrNo,
                );
            }

            AuditLogger::record('membership_application.board_rejected_and_refunded', $actor, $application, newValues: [
                'board_resolution_no' => $resolution->resolution_no,
                'refund_amount' => $refundAmount,
                'reason' => $reason,
            ]);

            return $application->fresh();
        });
    }

    public function fileAppeal(MembershipApplication $application, User $applicant): MembershipApplication
    {
        if ($application->status !== MembershipApplicationStatus::Rejected) {
            throw ValidationException::withMessages([
                'status' => 'Only a rejected membership application may be appealed to the General Assembly.',
            ]);
        }

        $appealDays = $this->policy->getInt('membership.appeal_decision_days', 30);

        $application->update([
            'status' => MembershipApplicationStatus::Appealed,
            'appealed_at' => now(),
            'appeal_due_at' => now()->addDays($appealDays)->toDateString(),
        ]);

        AuditLogger::record('membership_application.appealed', $applicant, $application);

        return $application->fresh();
    }

    /**
     * [HARD] Computed "Member entitled to vote / in good standing" flag.
     * All conditions must be true; if any fails, voting is suspended until resolved / lifted by the Board.
     *
     * @return array{
     *     entitled_to_vote: bool,
     *     in_good_standing: bool,
     *     checks: array<string, bool>,
     *     reasons: list<string>
     * }
     */
    public function evaluateGoodStanding(User $user): array
    {
        $profile = $user->memberProfile;
        $reasons = [];

        $isActiveMember = $user->role === UserRole::Member && $user->account_status === AccountStatus::Active && $profile !== null;
        if (! $isActiveMember) {
            $reasons[] = 'User is not an active regular member with a member profile.';
        }

        $parValue = $this->policy->getFloat('org.share_par_value', 500.00);
        $minPaidShares = $this->policy->getInt('membership.min_shares_paid_on_approval', 1);
        $minPaidCapital = round($minPaidShares * $parValue, 2);

        $paidFeeAndMinShares = $profile !== null && ((float) $profile->share_capital_balance >= $minPaidCapital);
        if (! $paidFeeAndMinShares) {
            $reasons[] = sprintf('Paid-up share capital is below the required ₱%s minimum.', number_format($minPaidCapital, 2));
        }

        // Check delinquency on loans or overdue repayment schedules
        $hasDelinquentLoan = Loan::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [
                LoanStatus::Overdue->value,
                LoanStatus::PastDue->value,
                LoanStatus::Defaulted->value,
                LoanStatus::LegalAction->value,
            ])
            ->exists();

        $hasOverdueSchedule = LoanRepaymentSchedule::query()
            ->whereHas('loan', fn ($q) => $q->where('user_id', $user->id)->whereNotIn('status', [LoanStatus::FullyPaid->value, LoanStatus::Closed->value]))
            ->where(function ($q): void {
                $q->where('status', 'overdue')
                    ->orWhere(function ($q2): void {
                        $q2->whereIn('status', ['upcoming', 'partial', 'pending'])
                            ->whereDate('due_date', '<', now()->toDateString());
                    });
            })
            ->exists();

        // Check delinquent unpaid share subscriptions past 2-year build-up window (when table exists)
        $hasDelinquentSubscription = false;
        if (Schema::hasTable('share_subscriptions')) {
            $hasDelinquentSubscription = DB::table('share_subscriptions')
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->whereNotNull('buildup_due_date')
                ->whereDate('buildup_due_date', '<', now()->toDateString())
                ->whereColumn('paid_amount', '<', 'total_subscribed_amount')
                ->exists();
        }

        $notDelinquent = ! $hasDelinquentLoan && ! $hasOverdueSchedule && ! $hasDelinquentSubscription;
        if (! $notDelinquent) {
            $reasons[] = 'Member has a delinquent loan, overdue installment, or past-due share subscription.';
        }

        $continuingEduDone = $profile !== null && (
            $profile->continuing_education_completed_at !== null
            || ($profile->joined_at !== null && $profile->joined_at->year === now()->year)
        );
        if (! $continuingEduDone) {
            $reasons[] = 'Required continuing cooperative education has not been completed.';
        }

        $patronageCompliant = $profile !== null && (bool) $profile->patronage_compliant;
        if (! $patronageCompliant) {
            $reasons[] = 'Member does not meet patronage and participation requirements.';
        }

        $notBoardSuspended = $profile !== null && ! (bool) $profile->voting_suspended_by_board;
        if (! $notBoardSuspended) {
            $reasons[] = 'Voting rights are currently suspended by the Board of Directors.';
        }

        $checks = [
            'is_active_member' => $isActiveMember,
            'paid_fee_and_min_shares' => $paidFeeAndMinShares,
            'not_delinquent' => $notDelinquent,
            'continuing_education_completed' => $continuingEduDone,
            'patronage_and_participation' => $patronageCompliant,
            'not_board_suspended' => $notBoardSuspended,
        ];

        $entitled = ! in_array(false, $checks, true);

        return [
            'entitled_to_vote' => $entitled,
            'in_good_standing' => $entitled,
            'checks' => $checks,
            'reasons' => $reasons,
        ];
    }

    /**
     * Initiate member termination (automatic, voluntary 60-day notice, or involuntary with hearing + 30-day appeal).
     *
     * @param  array<string, mixed>  $data
     */
    public function requestTermination(User $member, string $type, array $data, User $actor): MembershipTermination
    {
        $validTypes = ['automatic_death', 'automatic_insanity', 'voluntary', 'involuntary'];
        if (! in_array($type, $validTypes, true)) {
            throw ValidationException::withMessages([
                'termination_type' => 'Invalid termination type.',
            ]);
        }

        $noticeDate = Carbon::parse($data['notice_date'] ?? now()->toDateString());
        $effectiveDate = isset($data['effective_date']) ? Carbon::parse($data['effective_date']) : null;

        if ($type === 'voluntary') {
            $requiredNoticeDays = $this->policy->getInt('membership.voluntary_termination_notice_days', 60);
            if ($effectiveDate && $noticeDate->diffInDays($effectiveDate, false) < $requiredNoticeDays) {
                throw ValidationException::withMessages([
                    'effective_date' => "Bylaws [HARD]: Voluntary termination requires at least {$requiredNoticeDays} days' written notice to the Board.",
                ]);
            }
            $effectiveDate ??= $noticeDate->copy()->addDays($requiredNoticeDays);
        }

        if ($type === 'involuntary' && (empty($data['cause']) || empty($data['hearing_date']))) {
            throw ValidationException::withMessages([
                'hearing_date' => 'Bylaws [HARD]: Involuntary termination requires a stated cause, written notice, and a scheduled hearing date.',
            ]);
        }

        if (in_array($type, ['automatic_death', 'automatic_insanity'], true) && empty($data['next_of_kin_name'])) {
            throw ValidationException::withMessages([
                'next_of_kin_name' => 'Automatic termination requires recording the next of kin who assumes the member’s duties.',
            ]);
        }

        $appealDeadline = $type === 'involuntary'
            ? now()->addDays($this->policy->getInt('membership.involuntary_appeal_days', 30))->toDateString()
            : null;

        $termination = MembershipTermination::query()->create([
            'user_id' => $member->id,
            'termination_type' => $type,
            'status' => $type === 'involuntary' ? 'hearing_scheduled' : 'notice_filed',
            'notice_date' => $noticeDate->toDateString(),
            'effective_date' => $effectiveDate?->toDateString(),
            'hearing_date' => $data['hearing_date'] ?? null,
            'cause' => $data['cause'] ?? null,
            'written_decision_summary' => $data['written_decision_summary'] ?? null,
            'board_resolution_id' => $data['board_resolution_id'] ?? null,
            'appeal_deadline' => $appealDeadline,
            'next_of_kin_name' => $data['next_of_kin_name'] ?? null,
            'recorded_by' => $actor->id,
        ]);

        AuditLogger::record('membership_termination.requested', $actor, $termination, newValues: [
            'type' => $type,
            'member_id' => $member->id,
        ]);

        return $termination;
    }

    /**
     * [HARD] Process refund on termination with solvency guard:
     * No refund if it would leave cooperative total assets below total debts & liabilities.
     */
    public function processTerminationRefund(
        MembershipTermination $termination,
        float $cooperativeTotalAssets,
        float $cooperativeTotalLiabilities,
        User $actor,
        ?string $refundOrNo = null,
    ): MembershipTermination {
        $member = $termination->user;
        $profile = $member->memberProfile;

        $grossInterests = round(
            (float) ($profile?->share_capital_balance ?? 0)
            + (float) ($profile?->savings_balance ?? 0),
            2
        );

        $offsetLoans = $this->policy->getBool('membership.offset_loans_on_termination', true);
        $unpaidLoans = $offsetLoans
            ? (float) Loan::query()
                ->where('user_id', $member->id)
                ->whereNotIn('status', [LoanStatus::FullyPaid->value, LoanStatus::Closed->value])
                ->sum('outstanding_balance')
            : 0.0;

        $offsetApplied = round(min($grossInterests, $unpaidLoans), 2);
        $netRefund = round(max(0.0, $grossInterests - $offsetApplied), 2);

        $assetsAfterRefund = round($cooperativeTotalAssets - $netRefund, 2);

        if ($netRefund > 0 && $assetsAfterRefund < $cooperativeTotalLiabilities) {
            $termination->update([
                'gross_share_and_interests' => $grossInterests,
                'offset_loan_balance' => $offsetApplied,
                'refundable_amount' => $netRefund,
                'solvency_check_passed' => false,
                'status' => 'refund_deferred_insolvency',
            ]);

            AuditLogger::record('membership_termination.refund_blocked_insolvency', $actor, $termination, newValues: [
                'net_refund' => $netRefund,
                'assets_after_refund' => $assetsAfterRefund,
                'total_liabilities' => $cooperativeTotalLiabilities,
            ]);

            throw ValidationException::withMessages([
                'solvency' => 'Bylaws [HARD]: Refund blocked because payout would leave cooperative assets below debts and liabilities. Member continues receiving interest, patronage refund, and services until paid.',
            ]);
        }

        $termination->update([
            'gross_share_and_interests' => $grossInterests,
            'offset_loan_balance' => $offsetApplied,
            'refundable_amount' => $netRefund,
            'solvency_check_passed' => true,
            'refund_or_no' => $refundOrNo,
            'refunded_at' => now(),
            'status' => 'refund_completed',
        ]);

        $member->update(['account_status' => AccountStatus::Suspended]);

        AuditLogger::record('membership_termination.refund_completed', $actor, $termination, newValues: [
            'net_refund' => $netRefund,
            'offset_applied' => $offsetApplied,
        ]);

        return $termination->fresh();
    }
}
