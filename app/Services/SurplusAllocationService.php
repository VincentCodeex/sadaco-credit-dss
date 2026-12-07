<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\ChartOfAccount;
use App\Models\MemberProfile;
use App\Models\PatronageLedger;
use App\Models\ShareSubscription;
use App\Models\SurplusAllocation;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SurplusAllocationService
{
    public function __construct(
        private readonly PolicyService $policy,
        private readonly CapitalLedgerService $capitalLedger,
        private readonly JournalPostingService $journal,
    ) {}

    /**
     * [HARD] Allocate calendar-year net surplus. Percentages MUST sum to exactly 100.00%.
     * Statutory defaults: Reserve 10%, CETF 10% (5% local + 5% federation), CDF 3%, Optional 7%, ISC+Patronage 70%.
     *
     * @param  array<string, float>|null  $percentages
     */
    public function allocateYearEndSurplus(
        int $fiscalYear,
        float $netSurplus,
        ?array $percentages = null,
        float $iscShareOfPoolRatio = 0.50,
        ?User $approver = null,
    ): SurplusAllocation {
        if ($netSurplus <= 0) {
            throw ValidationException::withMessages([
                'net_surplus' => 'Net surplus must be greater than zero to allocate.',
            ]);
        }

        $reservePct = round((float) ($percentages['reserve_fund_pct'] ?? $this->policy->getFloat('surplus.reserve_fund_pct', 10.00)), 2);
        $cetfLocalPct = round((float) ($percentages['cetf_local_pct'] ?? $this->policy->getFloat('surplus.cetf_local_pct', 5.00)), 2);
        $cetfFedPct = round((float) ($percentages['cetf_federation_pct'] ?? $this->policy->getFloat('surplus.cetf_federation_pct', 5.00)), 2);
        $cdfPct = round((float) ($percentages['cdf_pct'] ?? $this->policy->getFloat('surplus.cdf_pct', 3.00)), 2);
        $optionalPct = round((float) ($percentages['optional_fund_pct'] ?? $this->policy->getFloat('surplus.optional_fund_pct', 7.00)), 2);
        $poolPct = round((float) ($percentages['isc_and_patronage_pct'] ?? $this->policy->getFloat('surplus.isc_and_patronage_pct', 70.00)), 2);

        $totalBasisPoints = (int) round(($reservePct + $cetfLocalPct + $cetfFedPct + $cdfPct + $optionalPct + $poolPct) * 100);

        if ($totalBasisPoints !== 10000) {
            throw ValidationException::withMessages([
                'percentages' => sprintf(
                    'Bylaws [HARD]: Surplus allocation percentages must total exactly 100.00%% (got %.2f%%).',
                    $totalBasisPoints / 100
                ),
            ]);
        }

        $reserveAmount = round($netSurplus * ($reservePct / 100.0), 2);
        $cetfLocalAmount = round($netSurplus * ($cetfLocalPct / 100.0), 2);
        $cetfFedAmount = round($netSurplus * ($cetfFedPct / 100.0), 2);
        $cdfAmount = round($netSurplus * ($cdfPct / 100.0), 2);
        $optionalAmount = round($netSurplus * ($optionalPct / 100.0), 2);
        $poolAmount = round($netSurplus * ($poolPct / 100.0), 2);

        $iscRatio = max(0.0, min(1.0, $iscShareOfPoolRatio));
        $iscAmount = round($poolAmount * $iscRatio, 2);
        $patronageAmount = round($poolAmount - $iscAmount, 2);

        $sumAllocated = round($reserveAmount + $cetfLocalAmount + $cetfFedAmount + $cdfAmount + $optionalAmount + $iscAmount + $patronageAmount, 2);
        $leftoverToReserve = round($netSurplus - $sumAllocated, 2);
        if ($leftoverToReserve < 0) {
            $patronageAmount = round($patronageAmount + $leftoverToReserve, 2);
            $leftoverToReserve = 0.0;
        }

        return DB::transaction(function () use (
            $fiscalYear,
            $netSurplus,
            $reservePct,
            $cetfLocalPct,
            $cetfFedPct,
            $cdfPct,
            $optionalPct,
            $poolPct,
            $reserveAmount,
            $cetfLocalAmount,
            $cetfFedAmount,
            $cdfAmount,
            $optionalAmount,
            $iscAmount,
            $patronageAmount,
            $leftoverToReserve,
            $approver
        ): SurplusAllocation {
            $allocation = SurplusAllocation::query()->create([
                'fiscal_year' => $fiscalYear,
                'net_surplus' => round($netSurplus, 2),
                'reserve_fund_pct' => $reservePct,
                'cetf_local_pct' => $cetfLocalPct,
                'cetf_federation_pct' => $cetfFedPct,
                'cdf_pct' => $cdfPct,
                'optional_fund_pct' => $optionalPct,
                'isc_and_patronage_pct' => $poolPct,
                'reserve_fund_amount' => round($reserveAmount + $leftoverToReserve, 2),
                'cetf_local_amount' => $cetfLocalAmount,
                'cetf_federation_amount' => $cetfFedAmount,
                'cdf_amount' => $cdfAmount,
                'optional_fund_amount' => $optionalAmount,
                'isc_amount' => $iscAmount,
                'patronage_amount' => $patronageAmount,
                'leftover_to_reserve' => $leftoverToReserve,
                'status' => 'approved',
                'approved_by' => $approver?->id,
                'approved_at' => now(),
            ]);

            if (ChartOfAccount::query()->where('account_code', '3150')->exists()) {
                $lines = [
                    ['account_code' => '3150', 'debit' => round($netSurplus, 2), 'memo' => "Allocate FY {$fiscalYear} net surplus"],
                ];

                $credits = [
                    ['3110', round($reserveAmount + $leftoverToReserve, 2), 'Statutory Reserve Fund'],
                    ['3120', $cetfLocalAmount, 'CETF — Local Cooperative Share'],
                    ['2050', $cetfFedAmount, 'CETF — Union/Federation Remittance'],
                    ['3130', $cdfAmount, 'Community Development Fund'],
                    ['3140', $optionalAmount, 'Optional / Land & Building Fund'],
                    ['2060', round($iscAmount + $patronageAmount, 2), 'ISC & Patronage Refund Pool'],
                ];

                foreach ($credits as [$code, $amt, $memo]) {
                    if ($amt > 0) {
                        $lines[] = ['account_code' => $code, 'credit' => $amt, 'memo' => $memo];
                    }
                }

                $this->journal->post(
                    description: "FY {$fiscalYear} Statutory Net Surplus Allocation",
                    lines: $lines,
                    actor: $approver,
                    referenceType: SurplusAllocation::class,
                    referenceId: $allocation->id,
                );
            }

            AuditLogger::record('surplus_allocation.approved', $approver, $allocation, newValues: [
                'fiscal_year' => $fiscalYear,
                'net_surplus' => round($netSurplus, 2),
                'total_pct' => $allocation->totalAllocatedPercentage(),
            ]);

            return $allocation;
        });
    }

    /**
     * Distribute patronage refund proportionally to all patrons (Members & Non-Members) at the same rate.
     *
     * @param  list<array{user: User, patronage_base: float, credit_to_additional_shares?: bool}>  $patronBases
     * @return list<PatronageLedger>
     */
    public function distributePatronageRefunds(
        SurplusAllocation $allocation,
        array $patronBases,
        ?User $actor = null,
        ?CarbonInterface $distributionDate = null,
    ): array {
        $totalBase = round(array_sum(array_column($patronBases, 'patronage_base')), 2);
        if ($totalBase <= 0) {
            throw ValidationException::withMessages([
                'patron_bases' => 'Total patronage base must be greater than zero.',
            ]);
        }

        $pool = (float) $allocation->patronage_amount;
        $rate = $pool / $totalBase;
        $conversionYears = $this->policy->getInt('patronage.non_member_conversion_years', 2);
        $date = $distributionDate ?? now();

        return DB::transaction(function () use ($allocation, $patronBases, $rate, $conversionYears, $actor, $date): array {
            $entries = [];

            foreach ($patronBases as $item) {
                /** @var User $user */
                $user = $item['user'];
                $base = round((float) $item['patronage_base'], 2);
                if ($base <= 0) {
                    continue;
                }

                $refund = round($base * $rate, 2);
                $isNonMember = $user->role === UserRole::NonMember;

                if ($isNonMember) {
                    $disposition = 'held_non_member_fund';
                    $expiresAt = $date->copy()->addYears($conversionYears)->toDateString();
                } else {
                    $unpaidSub = ShareSubscription::query()
                        ->where('user_id', $user->id)
                        ->where('status', 'active')
                        ->whereColumn('paid_amount', '<', 'total_subscribed_amount')
                        ->first();

                    if ($unpaidSub) {
                        $disposition = 'credited_unpaid_subscription';
                        $this->capitalLedger->recordSharePayment(
                            $unpaidSub,
                            $refund,
                            "PAT-{$allocation->fiscal_year}-{$user->id}",
                            $actor,
                            "Patronage refund FY {$allocation->fiscal_year} applied to unpaid subscription"
                        );
                    } elseif (! empty($item['credit_to_additional_shares'])) {
                        $disposition = 'credited_additional_shares';
                    } else {
                        $disposition = 'cash_payout';
                    }
                    $expiresAt = null;
                }

                $entries[] = PatronageLedger::query()->create([
                    'user_id' => $user->id,
                    'surplus_allocation_id' => $allocation->id,
                    'fiscal_year' => $allocation->fiscal_year,
                    'patron_type' => $isNonMember ? 'non_member' : 'member',
                    'patronage_base_amount' => $base,
                    'refund_rate' => round($rate, 6),
                    'refund_amount' => $refund,
                    'disposition' => $disposition,
                    'expires_at' => $expiresAt,
                    'posted_by' => $actor?->id,
                ]);
            }

            return $entries;
        });
    }

    /**
     * Evaluate a Non-Member patron's accumulated patronage fund for membership capital conversion within 2 years.
     * If expired without reaching minimum capital, forfeits to Reserve Fund or CETF per policy.
     *
     * @return array{
     *     accumulated_valid_fund: float,
     *     required_minimum_capital: float,
     *     converted: bool,
     *     forfeited_amount: float,
     *     share_subscription_id: int|null
     * }
     */
    public function evaluateNonMemberPatronageConversion(
        User $nonMember,
        bool $patronAgreesToJoin,
        ?User $actor = null,
        ?CarbonInterface $asOf = null,
    ): array {
        $now = $asOf ?? now();
        $parValue = $this->policy->getFloat('org.share_par_value', 500.00);
        $minShares = $this->policy->getInt('membership.min_shares_subscribed', 4);
        $requiredCapital = round($minShares * $parValue, 2);

        return DB::transaction(function () use ($nonMember, $patronAgreesToJoin, $actor, $now, $minShares, $requiredCapital): array {
            // 1. Forfeit any held patronage older than 2 years
            $expiredEntries = PatronageLedger::query()
                ->where('user_id', $nonMember->id)
                ->where('patron_type', 'non_member')
                ->where('disposition', 'held_non_member_fund')
                ->whereNotNull('expires_at')
                ->whereDate('expires_at', '<', $now->toDateString())
                ->get();

            $forfeitTarget = (string) $this->policy->get('patronage.non_member_forfeit_target', 'reserve_fund');
            $forfeitDisposition = $forfeitTarget === 'cetf' ? 'forfeited_to_cetf' : 'forfeited_to_reserve';
            $forfeitedAmount = 0.0;

            foreach ($expiredEntries as $expired) {
                $expired->update([
                    'disposition' => $forfeitDisposition,
                    'notes' => '2-year Non-Member patronage conversion window elapsed; credited to '.$forfeitTarget,
                ]);
                $forfeitedAmount = round($forfeitedAmount + (float) $expired->refund_amount, 2);
            }

            // 2. Sum active (non-expired) held patronage fund
            $validEntries = PatronageLedger::query()
                ->where('user_id', $nonMember->id)
                ->where('patron_type', 'non_member')
                ->where('disposition', 'held_non_member_fund')
                ->where(function ($q) use ($now): void {
                    $q->whereNull('expires_at')
                        ->orWhereDate('expires_at', '>=', $now->toDateString());
                })
                ->get();

            $accumulated = round((float) $validEntries->sum('refund_amount'), 2);
            $converted = false;
            $subscriptionId = null;

            if ($patronAgreesToJoin && $accumulated >= $requiredCapital) {
                $nonMember->update([
                    'role' => UserRole::Member,
                    'account_status' => AccountStatus::Active,
                ]);

                MemberProfile::query()->firstOrCreate(
                    ['user_id' => $nonMember->id],
                    [
                        'member_code' => 'SAD-'.$now->format('Y').'-'.str_pad((string) $nonMember->id, 5, '0', STR_PAD_LEFT),
                        'joined_at' => $now,
                        'membership_approved_at' => $now,
                        'continuing_education_completed_at' => $now,
                        'patronage_compliant' => true,
                    ]
                );

                $subscription = $this->capitalLedger->createSubscription(
                    member: $nonMember->fresh(),
                    sharesSubscribed: $minShares,
                    paymentMode: 'dividend_credit',
                    isInitial: true,
                    actor: $actor,
                );

                $this->capitalLedger->recordSharePayment(
                    subscription: $subscription,
                    amount: $accumulated,
                    orNumber: 'PAT-CONV-'.$nonMember->id.'-'.$now->format('Ymd'),
                    actor: $actor,
                    notes: 'Converted from Non-Member accumulated patronage refund within 2-year window',
                    paymentDate: $now,
                );

                foreach ($validEntries as $entry) {
                    $entry->update([
                        'disposition' => 'converted_to_membership',
                        'converted_at' => $now,
                        'notes' => "Converted to membership Share Subscription {$subscription->subscription_no}",
                    ]);
                }

                $converted = true;
                $subscriptionId = $subscription->id;

                AuditLogger::record('patronage.non_member_converted_to_membership', $actor ?? $nonMember, $subscription, newValues: [
                    'accumulated_fund' => $accumulated,
                    'subscription_id' => $subscription->id,
                ]);
            }

            return [
                'accumulated_valid_fund' => $accumulated,
                'required_minimum_capital' => $requiredCapital,
                'converted' => $converted,
                'forfeited_amount' => $forfeitedAmount,
                'share_subscription_id' => $subscriptionId,
            ];
        });
    }
}
