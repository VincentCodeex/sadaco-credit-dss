<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JournalPostingService
{
    /**
     * Post a balanced double-entry journal entry.
     *
     * @param  list<array{account_code: string, debit?: float|int|string, credit?: float|int|string, memo?: string|null}>  $lines
     */
    public function post(
        string $description,
        array $lines,
        ?User $actor = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $orNumber = null,
        ?CarbonInterface $entryDate = null,
        ?int $reversesId = null,
    ): JournalEntry {
        if (count($lines) < 2) {
            throw ValidationException::withMessages([
                'lines' => 'A double-entry journal must contain at least two lines.',
            ]);
        }

        $totalDebitCents = 0;
        $totalCreditCents = 0;
        $resolvedLines = [];

        foreach ($lines as $idx => $line) {
            $account = ChartOfAccount::query()
                ->where('account_code', $line['account_code'])
                ->where('is_active', true)
                ->first();

            if (! $account) {
                throw ValidationException::withMessages([
                    "lines.{$idx}.account_code" => "Chart of Account code '{$line['account_code']}' was not found or is inactive.",
                ]);
            }

            $debit = round((float) ($line['debit'] ?? 0), 2);
            $credit = round((float) ($line['credit'] ?? 0), 2);

            if ($debit < 0 || $credit < 0 || ($debit > 0 && $credit > 0) || ($debit === 0.0 && $credit === 0.0)) {
                throw ValidationException::withMessages([
                    "lines.{$idx}" => 'Each journal line must have either a positive debit or a positive credit (not both or zero).',
                ]);
            }

            $totalDebitCents += (int) round($debit * 100);
            $totalCreditCents += (int) round($credit * 100);

            $resolvedLines[] = [
                'account_id' => $account->id,
                'debit' => $debit,
                'credit' => $credit,
                'memo' => $line['memo'] ?? null,
            ];
        }

        if ($totalDebitCents <= 0 || $totalDebitCents !== $totalCreditCents) {
            throw ValidationException::withMessages([
                'lines' => sprintf(
                    'Journal entry is unbalanced: total debits (₱%s) must equal total credits (₱%s).',
                    number_format($totalDebitCents / 100, 2),
                    number_format($totalCreditCents / 100, 2)
                ),
            ]);
        }

        return DB::transaction(function () use (
            $description,
            $resolvedLines,
            $actor,
            $referenceType,
            $referenceId,
            $orNumber,
            $entryDate,
            $reversesId,
            $totalDebitCents
        ): JournalEntry {
            $date = ($entryDate ?? now())->toDateString();
            $entryNo = 'JE-'.now()->format('Ymd').'-'.str_pad((string) (JournalEntry::query()->count() + 1), 5, '0', STR_PAD_LEFT);

            while (JournalEntry::query()->where('entry_no', $entryNo)->exists()) {
                $entryNo = 'JE-'.now()->format('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            }

            $entry = JournalEntry::query()->create([
                'entry_no' => $entryNo,
                'entry_date' => $date,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'description' => $description,
                'or_number' => $orNumber,
                'posted_by' => $actor?->id,
                'reverses_id' => $reversesId,
            ]);

            foreach ($resolvedLines as $resolved) {
                $entry->lines()->create($resolved);
            }

            AuditLogger::record(
                action: $reversesId ? 'journal_entry.reversed' : 'journal_entry.posted',
                actor: $actor,
                auditable: $entry,
                newValues: [
                    'entry_no' => $entry->entry_no,
                    'amount' => round($totalDebitCents / 100, 2),
                    'or_number' => $orNumber,
                    'reverses_id' => $reversesId,
                ],
            );

            return $entry->load('lines.account');
        });
    }

    public function reverse(JournalEntry $original, string $reason, ?User $actor = null): JournalEntry
    {
        $original->loadMissing('lines.account');

        $reversingLines = [];
        foreach ($original->lines as $line) {
            $reversingLines[] = [
                'account_code' => $line->account->account_code,
                'debit' => (float) $line->credit,
                'credit' => (float) $line->debit,
                'memo' => 'Reversal: '.$reason,
            ];
        }

        return $this->post(
            description: "Reversal of {$original->entry_no}: {$reason}",
            lines: $reversingLines,
            actor: $actor,
            referenceType: $original->reference_type,
            referenceId: $original->reference_id,
            orNumber: $original->or_number,
            entryDate: now(),
            reversesId: $original->id,
        );
    }

    /**
     * Treasurer daily cash position report (Cash on Hand 1010, Cash in Bank 1020, Petty Cash 1030).
     *
     * @return array{
     *     date: string,
     *     accounts: array<string, array{name: string, opening_balance: float, inflows: float, outflows: float, closing_balance: float}>,
     *     total_cash_position: float
     * }
     */
    public function dailyCashPosition(?CarbonInterface $date = null): array
    {
        $targetDate = ($date ?? now())->toDateString();
        $cashCodes = ['1010', '1020', '1030'];
        $accounts = [];
        $grandTotal = 0.0;

        foreach ($cashCodes as $code) {
            $account = ChartOfAccount::query()->where('account_code', $code)->first();
            if (! $account) {
                continue;
            }

            $prior = DB::table('journal_lines')
                ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
                ->where('journal_lines.account_id', $account->id)
                ->whereDate('journal_entries.entry_date', '<', $targetDate)
                ->selectRaw('COALESCE(SUM(debit), 0) as debits, COALESCE(SUM(credit), 0) as credits')
                ->first();

            $today = DB::table('journal_lines')
                ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
                ->where('journal_lines.account_id', $account->id)
                ->whereDate('journal_entries.entry_date', '=', $targetDate)
                ->selectRaw('COALESCE(SUM(debit), 0) as debits, COALESCE(SUM(credit), 0) as credits')
                ->first();

            $opening = round(((float) ($prior->debits ?? 0)) - ((float) ($prior->credits ?? 0)), 2);
            $inflows = round((float) ($today->debits ?? 0), 2);
            $outflows = round((float) ($today->credits ?? 0), 2);
            $closing = round($opening + $inflows - $outflows, 2);

            $accounts[$code] = [
                'name' => $account->account_name,
                'opening_balance' => $opening,
                'inflows' => $inflows,
                'outflows' => $outflows,
                'closing_balance' => $closing,
            ];

            $grandTotal = round($grandTotal + $closing, 2);
        }

        return [
            'date' => $targetDate,
            'accounts' => $accounts,
            'total_cash_position' => $grandTotal,
        ];
    }
}
