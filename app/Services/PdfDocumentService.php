<?php

namespace App\Services;

use App\Models\DemandLetter;
use App\Models\Loan;
use App\Models\ShareCertificate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class PdfDocumentService
{
    public function generateShareCertificate(ShareCertificate $certificate): string
    {
        $certificate->loadMissing(['user.memberProfile', 'annualSharePledge', 'issuer']);

        $pdf = Pdf::loadView('pdfs.share-certificate', [
            'certificate' => $certificate,
            'logoPath' => public_path('images/sadaco-logo.jpg'),
        ])->setPaper('letter', 'landscape');

        $path = "certificates/{$certificate->certificate_number}.pdf";
        Storage::disk((string) config('sadaco.uploads.disk', 'local'))->put($path, $pdf->output());

        $certificate->update(['pdf_path' => $path]);

        return $path;
    }

    public function generateDemandLetter(DemandLetter $letter): string
    {
        $letter->loadMissing(['loan.user.memberProfile', 'loan.loanProduct', 'loan.repaymentSchedules', 'generator']);

        $pdf = Pdf::loadView('pdfs.demand-letter', [
            'letter' => $letter,
            'logoPath' => public_path('images/sadaco-logo.jpg'),
        ])->setPaper('letter', 'portrait');

        $path = "demand-letters/{$letter->reference_no}.pdf";
        Storage::disk((string) config('sadaco.uploads.disk', 'local'))->put($path, $pdf->output());

        $letter->update(['pdf_path' => $path]);

        return $path;
    }

    public function downloadLoanDisclosure(Loan $loan): Response
    {
        $loan->loadMissing(['user.memberProfile', 'loanProduct', 'deductions', 'repaymentSchedules', 'disburser']);

        $pdf = Pdf::loadView('pdfs.loan-disclosure', [
            'loan' => $loan,
            'logoPath' => public_path('images/sadaco-logo.jpg'),
        ])->setPaper('letter', 'portrait');

        return $pdf->download("Loan-Disclosure-{$loan->loan_no}.pdf");
    }
}
