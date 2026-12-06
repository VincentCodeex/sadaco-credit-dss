<?php

namespace App\Http\Controllers\Portal;

use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use App\Models\FacilityBooking;
use App\Models\FacilityPayment;
use App\Models\Loan;
use App\Models\LoanRepayment;
use App\Models\MemberProfile;
use App\Models\PassbookTransaction;
use App\Services\AuditLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function export(Request $request, string $type, string $format): StreamedResponse|Response
    {
        abort_unless(in_array($type, ['membership', 'loans', 'savings', 'repayments', 'facilities', 'financial'], true), 404);
        abort_unless(in_array($format, ['csv', 'pdf'], true), 404);

        $from = $request->query('from');
        $to = $request->query('to');

        [$title, $headers, $rows] = $this->buildDataset($type, $from, $to);

        AuditLogger::record('reports.exported', $request->user(), null, null, [
            'type' => $type,
            'format' => $format,
            'from' => $from,
            'to' => $to,
            'row_count' => count($rows),
        ], $request);

        $filename = "sadaco-{$type}-report-".now()->format('Ymd-His');

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('pdfs.report-export', [
                'reportTitle' => $title,
                'headers' => $headers,
                'rows' => $rows,
                'from' => $from,
                'to' => $to,
                'logoPath' => public_path('images/sadaco-logo.jpg'),
            ])->setPaper('letter', 'landscape');

            return $pdf->download("{$filename}.pdf");
        }

        return response()->streamDownload(function () use ($headers, $rows): void {
            $out = fopen('php://output', 'w');
            if ($out !== false) {
                fputcsv($out, $headers);
                foreach ($rows as $row) {
                    fputcsv($out, $row);
                }
                fclose($out);
            }
        }, "{$filename}.csv", ['Content-Type' => 'text/csv']);
    }

    /**
     * @return array{0: string, 1: list<string>, 2: list<list<string>>}
     */
    private function buildDataset(string $type, mixed $from, mixed $to): array
    {
        return match ($type) {
            'membership' => [
                'SADACO Membership Directory Report',
                ['Member Code', 'Full Name', 'Email', 'Barangay', 'Land Tenure', 'Farm Size (ha)', 'Loan Cycle', 'Joined Date'],
                MemberProfile::query()
                    ->with('user')
                    ->when($from, fn ($q) => $q->whereDate('joined_at', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('joined_at', '<=', $to))
                    ->orderBy('member_code')
                    ->get()
                    ->map(fn ($m): array => [
                        (string) $m->member_code,
                        (string) ($m->user?->name ?? ''),
                        (string) ($m->user?->email ?? ''),
                        (string) ($m->barangay ?? '-'),
                        (string) ($m->land_tenure ?? '-'),
                        number_format((float) $m->farm_size_ha, 2),
                        (string) $m->current_loan_cycle,
                        $m->joined_at?->format('Y-m-d') ?? '-',
                    ])->all(),
            ],
            'loans' => [
                'SADACO Loan Portfolio Report',
                ['Loan No.', 'Borrower', 'Product', 'Principal (PHP)', 'Deductions', 'Net Proceeds', 'Outstanding', 'Status', 'Disbursed At'],
                Loan::query()
                    ->with(['user', 'loanProduct'])
                    ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
                    ->latest()
                    ->get()
                    ->map(fn ($l): array => [
                        (string) $l->loan_no,
                        (string) ($l->user?->name ?? ''),
                        (string) ($l->loanProduct?->name ?? ''),
                        number_format((float) $l->principal_amount, 2),
                        number_format((float) $l->total_deductions, 2),
                        number_format((float) $l->net_proceeds, 2),
                        number_format((float) $l->outstanding_balance, 2),
                        $l->status->value,
                        $l->disbursed_at?->format('Y-m-d') ?? 'Pending',
                    ])->all(),
            ],
            'savings' => [
                'SADACO Share Capital, CBU & Savings Report',
                ['Member Code', 'Member Name', 'Share Capital (PHP)', 'CBU Balance (PHP)', 'Savings Balance (PHP)', 'Total Equity/Deposits (PHP)'],
                MemberProfile::query()
                    ->with('user')
                    ->orderBy('member_code')
                    ->get()
                    ->map(fn ($m): array => [
                        (string) $m->member_code,
                        (string) ($m->user?->name ?? ''),
                        number_format((float) $m->share_capital_balance, 2),
                        number_format((float) $m->cbu_balance, 2),
                        number_format((float) $m->savings_balance, 2),
                        number_format((float) $m->share_capital_balance + (float) $m->cbu_balance + (float) $m->savings_balance, 2),
                    ])->all(),
            ],
            'repayments' => [
                'SADACO Loan Repayment Collection Report',
                ['Payment Date', 'Loan No.', 'Borrower', 'OR Number', 'Amount Paid', 'Principal', 'Interest', 'Penalty'],
                LoanRepayment::query()
                    ->with(['loan.user'])
                    ->when($from, fn ($q) => $q->whereDate('payment_date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('payment_date', '<=', $to))
                    ->latest('payment_date')
                    ->get()
                    ->map(fn ($r): array => [
                        $r->payment_date?->format('Y-m-d') ?? '-',
                        (string) ($r->loan?->loan_no ?? ''),
                        (string) ($r->loan?->user?->name ?? ''),
                        (string) ($r->or_number ?? '-'),
                        number_format((float) $r->amount_paid, 2),
                        number_format((float) $r->principal_paid, 2),
                        number_format((float) $r->interest_paid, 2),
                        number_format((float) $r->penalty_paid, 2),
                    ])->all(),
            ],
            'facilities' => [
                'SADACO Pre- & Post-Harvest Facility Usage Report',
                ['Booking No.', 'Facility', 'Client', 'Type', 'Scheduled Date', 'Location', 'Fee (PHP)', 'Payment', 'Status', 'Operator'],
                FacilityBooking::query()
                    ->with(['facility', 'user', 'jobOrder.operator'])
                    ->when($from, fn ($q) => $q->whereDate('scheduled_date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('scheduled_date', '<=', $to))
                    ->latest('scheduled_date')
                    ->get()
                    ->map(fn ($b): array => [
                        (string) $b->booking_no,
                        (string) ($b->facility?->name ?? ''),
                        (string) ($b->user?->name ?? ''),
                        (string) $b->booker_type,
                        $b->scheduled_date?->format('Y-m-d') ?? '-',
                        (string) $b->operating_location,
                        number_format((float) $b->computed_fee, 2),
                        (string) $b->payment_status,
                        $b->status->value,
                        (string) ($b->jobOrder?->operator?->name ?? 'Unassigned'),
                    ])->all(),
            ],
            default => [
                'SADACO Consolidated Financial Summary Report',
                ['Financial Line Item', 'Amount / Count'],
                [
                    ['Total Member Share Capital', 'PHP '.number_format((float) MemberProfile::query()->sum('share_capital_balance'), 2)],
                    ['Total Capital Build-Up (CBU)', 'PHP '.number_format((float) MemberProfile::query()->sum('cbu_balance'), 2)],
                    ['Total Member Savings', 'PHP '.number_format((float) MemberProfile::query()->sum('savings_balance'), 2)],
                    ['Total Loan Principal Disbursed', 'PHP '.number_format((float) Loan::query()->whereNotNull('disbursed_at')->sum('principal_amount'), 2)],
                    ['Active & Overdue Loan Portfolio', 'PHP '.number_format((float) Loan::query()->whereIn('status', [LoanStatus::Active, LoanStatus::Overdue])->sum('outstanding_balance'), 2)],
                    ['Total Loan Repayments Collected', 'PHP '.number_format((float) LoanRepayment::query()->sum('amount_paid'), 2)],
                    ['Total Facility Service Revenue Collected', 'PHP '.number_format((float) FacilityPayment::query()->sum('amount'), 2)],
                    ['Total Passbook Transactions Posted', (string) PassbookTransaction::query()->count()],
                ],
            ],
        };
    }
}
