<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\LoanStatus;
use App\Enums\UserRole;
use App\Models\CommitteeAssignment;
use App\Models\GovernanceEvent;
use App\Models\Loan;
use App\Models\MemberProfile;
use App\Models\SurplusAllocation;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class GovernanceService
{
    public function __construct(
        private readonly PolicyService $policy,
        private readonly MembershipRuleService $membershipRules,
        private readonly JournalPostingService $journal,
    ) {}

    /**
     * Secretary's certified list of Members entitled to vote (in good standing).
     *
     * @return Collection<int, User>
     */
    public function certifiedVotingEligibleList(): Collection
    {
        return User::query()
            ->with('memberProfile')
            ->where('role', UserRole::Member)
            ->where('account_status', AccountStatus::Active)
            ->get()
            ->filter(fn (User $member): bool => $this->membershipRules->evaluateGoodStanding($member)['entitled_to_vote'])
            ->values();
    }

    /**
     * Evaluate Bylaws Section 9 director candidacy eligibility:
     * voting-eligible, paid minimum capital, no delinquent account, patronized cooperative,
     * and member in good standing for >= 2 years.
     *
     * @return array{eligible: bool, checks: array<string, bool>, reasons: list<string>}
     */
    public function evaluateDirectorEligibility(User $member, ?CarbonInterface $asOf = null): array
    {
        $standing = $this->membershipRules->evaluateGoodStanding($member);
        $profile = $member->memberProfile;
        $minYears = $this->policy->getInt('governance.director_min_membership_years', 2);
        $now = $asOf ?? now();

        $joinedAt = $profile?->membership_approved_at ?? $profile?->joined_at;
        $meetsTenure = $joinedAt !== null && $joinedAt->copy()->addYears($minYears)->lte($now);

        $reasons = $standing['reasons'];
        if (! $meetsTenure) {
            $reasons[] = "Director candidate must have been a member in good standing for at least {$minYears} years.";
        }

        $checks = [
            ...$standing['checks'],
            'min_membership_tenure' => $meetsTenure,
        ];

        return [
            'eligible' => $standing['entitled_to_vote'] && $meetsTenure,
            'checks' => $checks,
            'reasons' => $reasons,
        ];
    }

    /**
     * Record Annual / Special General Assembly with >= 7-day notice check and 25% quorum check.
     */
    public function recordGeneralAssembly(
        string $title,
        CarbonInterface $eventDate,
        CarbonInterface $noticeSentAt,
        int $attendeesCount,
        User $actor,
        string $eventType = 'annual_ga',
    ): GovernanceEvent {
        $requiredNoticeDays = $this->policy->getInt('governance.ga_notice_days', 7);
        if ($noticeSentAt->diffInDays($eventDate, false) < $requiredNoticeDays) {
            throw ValidationException::withMessages([
                'notice_sent_at' => "Bylaws [HARD]: General Assembly requires at least {$requiredNoticeDays} days' written notice.",
            ]);
        }

        $eligibleCount = $this->certifiedVotingEligibleList()->count();
        $quorumPct = $this->policy->getFloat('governance.ga_quorum_pct', 25.00);
        $requiredAttendees = (int) ceil($eligibleCount * ($quorumPct / 100.0));
        $quorumMet = $eligibleCount > 0 && $attendeesCount >= $requiredAttendees;

        $event = GovernanceEvent::query()->create([
            'event_type' => $eventType,
            'title' => $title,
            'event_date' => $eventDate->toDateString(),
            'notice_sent_at' => $noticeSentAt,
            'eligible_voters_count' => $eligibleCount,
            'attendees_count' => $attendeesCount,
            'quorum_percentage_required' => $quorumPct,
            'quorum_met' => $quorumMet,
            'created_by' => $actor->id,
        ]);

        AuditLogger::record('governance_event.recorded', $actor, $event, newValues: [
            'eligible_voters_count' => $eligibleCount,
            'attendees_count' => $attendeesCount,
            'quorum_met' => $quorumMet,
        ]);

        return $event;
    }

    /**
     * CDA Cooperative Annual Progress Report (CAPR) compliance pack (due within 120 days after fiscal year-end).
     *
     * @return array<string, mixed>
     */
    public function caprCompliancePack(int $fiscalYear): array
    {
        $caprDays = $this->policy->getInt('governance.capr_deadline_days_after_fy', 120);
        $gaDays = $this->policy->getInt('governance.ga_deadline_days_after_fy', 90);
        $fyEnd = Carbon::create($fiscalYear, 12, 31, 0, 0, 0, 'Asia/Manila');

        $eligibleVoters = $this->certifiedVotingEligibleList();
        $totalActiveMembers = User::query()
            ->where('role', UserRole::Member)
            ->where('account_status', AccountStatus::Active)
            ->count();

        $surplus = SurplusAllocation::query()->where('fiscal_year', $fiscalYear)->first();
        $activeOfficers = CommitteeAssignment::query()
            ->with('user:id,name,email')
            ->where('is_active', true)
            ->get()
            ->map(fn (CommitteeAssignment $a): array => [
                'user_name' => $a->user?->name,
                'role_flag' => $a->role_flag->value,
                'role_label' => $a->role_flag->label(),
                'term_start' => $a->term_start?->toDateString(),
                'term_end' => $a->term_end?->toDateString(),
            ])
            ->values()
            ->all();

        return [
            'fiscal_year' => $fiscalYear,
            'organization' => $this->policy->organizationHeader(),
            'deadlines' => [
                'annual_ga_deadline' => $fyEnd->copy()->addDays($gaDays)->toDateString(),
                'cda_capr_deadline' => $fyEnd->copy()->addDays($caprDays)->toDateString(),
            ],
            'membership_summary' => [
                'total_active_members' => $totalActiveMembers,
                'certified_voting_eligible_members' => $eligibleVoters->count(),
                'total_share_capital' => round((float) MemberProfile::query()->sum('share_capital_balance'), 2),
                'total_cbu_balance' => round((float) MemberProfile::query()->sum('cbu_balance'), 2),
                'total_savings_balance' => round((float) MemberProfile::query()->sum('savings_balance'), 2),
            ],
            'lending_summary' => [
                'active_loans_count' => Loan::query()->where('status', LoanStatus::Active)->count(),
                'delinquent_loans_count' => Loan::query()->whereIn('status', [
                    LoanStatus::Overdue->value,
                    LoanStatus::PastDue->value,
                    LoanStatus::Defaulted->value,
                    LoanStatus::LegalAction->value,
                ])->count(),
                'total_outstanding_portfolio' => round((float) Loan::query()
                    ->whereNotIn('status', [LoanStatus::FullyPaid->value, LoanStatus::Closed->value])
                    ->sum('outstanding_balance'), 2),
            ],
            'surplus_allocation' => $surplus ? [
                'net_surplus' => (float) $surplus->net_surplus,
                'total_pct' => $surplus->totalAllocatedPercentage(),
                'reserve_fund_amount' => (float) $surplus->reserve_fund_amount,
                'cetf_local_amount' => (float) $surplus->cetf_local_amount,
                'cetf_federation_amount' => (float) $surplus->cetf_federation_amount,
                'cdf_amount' => (float) $surplus->cdf_amount,
                'optional_fund_amount' => (float) $surplus->optional_fund_amount,
                'isc_amount' => (float) $surplus->isc_amount,
                'patronage_amount' => (float) $surplus->patronage_amount,
            ] : null,
            'treasurer_daily_cash_position' => $this->journal->dailyCashPosition(),
            'active_officers_and_committees' => $activeOfficers,
            'required_cda_attachments' => [
                'social_audit_report',
                'governance_and_management_audit_report_with_conciliation_mediation',
                'audited_financial_statements',
                'list_of_officers_and_trainings',
            ],
        ];
    }
}
