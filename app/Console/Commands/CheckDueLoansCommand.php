<?php

namespace App\Console\Commands;

use App\Enums\LoanStatus;
use App\Models\LoanRepaymentSchedule;
use App\Notifications\SadacoNotification;
use App\Services\AuditLogger;
use Illuminate\Console\Command;

class CheckDueLoansCommand extends Command
{
    protected $signature = 'sadaco:check-due-loans {--reminder-days=3 : Days ahead to send upcoming due-date reminders}';

    protected $description = 'Flag overdue loan installments and dispatch in-app due-date reminders to SADACO Members.';

    public function handle(): int
    {
        $today = now()->toDateString();
        $reminderDays = max(1, (int) $this->option('reminder-days'));
        $reminderCutoff = now()->addDays($reminderDays)->toDateString();

        $overdueCount = 0;
        $reminderCount = 0;

        // 1. Flag past-due unpaid installments as overdue
        $pastDueSchedules = LoanRepaymentSchedule::query()
            ->with(['loan.user'])
            ->whereDate('due_date', '<', $today)
            ->whereIn('status', ['upcoming', 'partial'])
            ->get();

        foreach ($pastDueSchedules as $schedule) {
            $schedule->update(['status' => 'overdue']);
            $loan = $schedule->loan;

            if ($loan && $loan->status === LoanStatus::Active) {
                $loan->update(['status' => LoanStatus::Overdue]);
            }

            if ($loan?->user) {
                $loan->user->notify(new SadacoNotification(
                    'Overdue Loan Installment Notice',
                    "Installment #{$schedule->installment_no} for loan {$loan->loan_no} (due {$schedule->due_date->format('M d, Y')}) is now overdue. Please visit the SADACO office to settle your obligation.",
                    'loan_due_date',
                    ['loan_id' => $loan->id, 'schedule_id' => $schedule->id],
                ));
            }

            $overdueCount++;
        }

        // 2. Send upcoming due-date reminders (today through +reminder-days)
        $upcomingSchedules = LoanRepaymentSchedule::query()
            ->with(['loan.user'])
            ->whereDate('due_date', '>=', $today)
            ->whereDate('due_date', '<=', $reminderCutoff)
            ->whereIn('status', ['upcoming', 'partial'])
            ->get();

        foreach ($upcomingSchedules as $schedule) {
            $loan = $schedule->loan;
            if (! $loan?->user) {
                continue;
            }

            $alreadyNotifiedToday = $loan->user->notifications()
                ->whereDate('created_at', $today)
                ->get()
                ->contains(fn ($n): bool => ($n->data['category'] ?? null) === 'loan_due_date'
                    && (int) ($n->data['meta']['schedule_id'] ?? 0) === $schedule->id);

            if ($alreadyNotifiedToday) {
                continue;
            }

            $amountLeft = max(0.0, ((float) $schedule->total_due) + ((float) $schedule->penalty_due) - ((float) $schedule->amount_paid));

            $loan->user->notify(new SadacoNotification(
                'Upcoming Loan Payment Reminder',
                "Reminder: Installment #{$schedule->installment_no} for loan {$loan->loan_no} (PHP ".number_format($amountLeft, 2).") is due on {$schedule->due_date->format('M d, Y')}.",
                'loan_due_date',
                ['loan_id' => $loan->id, 'schedule_id' => $schedule->id],
            ));

            $reminderCount++;
        }

        AuditLogger::record('system.due_loans_checked', null, null, null, [
            'overdue_flagged' => $overdueCount,
            'reminders_sent' => $reminderCount,
        ]);

        $this->info("Due-loan check complete: {$overdueCount} overdue installment(s) flagged, {$reminderCount} reminder(s) sent.");

        return self::SUCCESS;
    }
}
