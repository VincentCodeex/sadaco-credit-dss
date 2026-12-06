<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\LivelihoodReviewStatus;
use App\Enums\LoanStatus;
use App\Enums\UserRole;
use App\Models\LivelihoodRewardCandidate;
use App\Models\LivelihoodRewardCriteria;
use App\Models\LivelihoodRewardRun;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LivelihoodRewardService
{
    public function evaluateMembers(string $periodLabel, User $actor): LivelihoodRewardRun
    {
        $criteria = LivelihoodRewardCriteria::query()
            ->where('is_active', true)
            ->latest('id')
            ->firstOrFail();

        $rules = (array) $criteria->criteria_json;

        $members = User::query()
            ->where('role', UserRole::Member)
            ->with(['memberProfile', 'loans.repaymentSchedules', 'annualSharePledges'])
            ->get();

        return DB::transaction(function () use ($periodLabel, $actor, $criteria, $rules, $members): LivelihoodRewardRun {
            $run = LivelihoodRewardRun::query()->create([
                'period_label' => $periodLabel,
                'criteria_id' => $criteria->id,
                'criteria_snapshot_json' => $rules,
                'total_evaluated' => $members->count(),
                'total_qualified' => 0,
                'run_by' => $actor->id,
                'run_at' => now(),
            ]);

            $qualifiedCount = 0;

            foreach ($members as $member) {
                $evaluation = $this->evaluateSingleMember($member, $rules);

                if ($evaluation['is_eligible']) {
                    $qualifiedCount++;
                }

                LivelihoodRewardCandidate::query()->create([
                    'livelihood_reward_run_id' => $run->id,
                    'user_id' => $member->id,
                    'is_eligible' => $evaluation['is_eligible'],
                    'score' => $evaluation['score'],
                    'criteria_evaluation_json' => $evaluation['checks'],
                    'review_status' => LivelihoodReviewStatus::Identified,
                ]);
            }

            $run->update(['total_qualified' => $qualifiedCount]);

            AuditLogger::record('livelihood.evaluated', $actor, $run, null, [
                'period_label' => $periodLabel,
                'total_evaluated' => $members->count(),
                'total_qualified' => $qualifiedCount,
            ]);

            return $run->fresh(['candidates.user']);
        });
    }

    /**
     * @param  array<string, mixed>  $rules
     * @return array{is_eligible: bool, score: float, checks: array<string, array{passed: bool, actual: mixed, required: mixed}>}
     */
    private function evaluateSingleMember(User $member, array $rules): array
    {
        $profile = $member->memberProfile;
        $checks = [];

        $requireActive = (bool) ($rules['require_active_status'] ?? true);
        if ($requireActive) {
            $checks['active_status'] = [
                'passed' => $member->account_status === AccountStatus::Active,
                'actual' => $member->account_status->value,
                'required' => AccountStatus::Active->value,
            ];
        }

        $minMonths = (int) ($rules['min_membership_months'] ?? 0);
        $actualMonths = $profile?->joined_at ? (int) $profile->joined_at->diffInMonths(now()) : 0;
        $checks['min_membership_months'] = [
            'passed' => $actualMonths >= $minMonths,
            'actual' => $actualMonths,
            'required' => $minMonths,
        ];

        $minCbu = (float) ($rules['min_cbu_balance'] ?? 0);
        $actualCbu = (float) ($profile?->cbu_balance ?? 0);
        $checks['min_cbu_balance'] = [
            'passed' => $actualCbu >= $minCbu,
            'actual' => $actualCbu,
            'required' => $minCbu,
        ];

        $minShare = (float) ($rules['min_share_capital'] ?? 0);
        $actualShare = (float) ($profile?->share_capital_balance ?? 0);
        $checks['min_share_capital'] = [
            'passed' => $actualShare >= $minShare,
            'actual' => $actualShare,
            'required' => $minShare,
        ];

        $minCompletedLoans = (int) ($rules['min_completed_loans'] ?? 0);
        $actualCompletedLoans = $member->loans->where('status', LoanStatus::FullyPaid)->count();
        $checks['min_completed_loans'] = [
            'passed' => $actualCompletedLoans >= $minCompletedLoans,
            'actual' => $actualCompletedLoans,
            'required' => $minCompletedLoans,
        ];

        $maxOverdue = (int) ($rules['max_overdue_installments'] ?? 0);
        $actualOverdue = $member->loans->sum(
            fn ($loan): int => $loan->repaymentSchedules->where('status', 'overdue')->count()
        );
        $checks['max_overdue_installments'] = [
            'passed' => $actualOverdue <= $maxOverdue,
            'actual' => $actualOverdue,
            'required' => $maxOverdue,
        ];

        if ((bool) ($rules['require_paid_annual_pledge'] ?? false)) {
            $paidCurrentYear = $member->annualSharePledges
                ->where('pledge_year', now()->year)
                ->where('status', 'fully_paid')
                ->isNotEmpty();

            $checks['paid_annual_pledge'] = [
                'passed' => $paidCurrentYear,
                'actual' => $paidCurrentYear,
                'required' => true,
            ];
        }

        $totalChecks = count($checks);
        $passedChecks = collect($checks)->where('passed', true)->count();
        $score = $totalChecks > 0 ? round(($passedChecks / $totalChecks) * 100, 2) : 0.0;

        return [
            'is_eligible' => $totalChecks > 0 && $passedChecks === $totalChecks,
            'score' => $score,
            'checks' => $checks,
        ];
    }
}
