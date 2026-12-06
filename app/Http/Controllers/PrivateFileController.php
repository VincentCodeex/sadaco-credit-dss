<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\DemandLetter;
use App\Models\Loan;
use App\Models\LoanCommitment;
use App\Models\LoanDocument;
use App\Models\MembershipDocument;
use App\Models\ShareCertificate;
use App\Models\User;
use App\Services\PdfDocumentService;
use App\Services\PrivateFileService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateFileController extends Controller
{
    public function __construct(
        private readonly PrivateFileService $files,
        private readonly PdfDocumentService $pdfs,
    ) {}

    public function membershipDocument(Request $request, MembershipDocument $document): StreamedResponse
    {
        $this->authorizeOwnerOrStaff($request->user(), $document->membershipApplication->user_id);

        return $this->files->download($document->file_path, $document->original_name);
    }

    public function loanDocument(Request $request, LoanDocument $document): StreamedResponse
    {
        $this->authorizeOwnerOrStaff($request->user(), $document->loanApplication->user_id);

        return $this->files->download($document->file_path, $document->original_name);
    }

    public function loanCommitment(Request $request, LoanCommitment $commitment): StreamedResponse
    {
        $this->authorizeOwnerOrStaff($request->user(), $commitment->loanApplication->user_id);

        return $this->files->download($commitment->file_path, $commitment->original_name);
    }

    public function shareCertificate(Request $request, ShareCertificate $certificate): StreamedResponse
    {
        $this->authorizeOwnerOrStaff($request->user(), $certificate->user_id);
        abort_if(empty($certificate->pdf_path), 404, 'Share Certificate PDF has not been generated yet.');

        return $this->files->download($certificate->pdf_path, "{$certificate->certificate_number}.pdf");
    }

    public function demandLetter(Request $request, DemandLetter $letter): StreamedResponse
    {
        $this->authorizeOwnerOrStaff($request->user(), $letter->loan->user_id);
        abort_if(empty($letter->pdf_path), 404, 'Demand Letter PDF has not been generated yet.');

        return $this->files->download($letter->pdf_path, "{$letter->reference_no}.pdf");
    }

    public function loanDisclosure(Request $request, Loan $loan): Response
    {
        $this->authorizeOwnerOrStaff($request->user(), $loan->user_id);

        return $this->pdfs->downloadLoanDisclosure($loan);
    }

    private function authorizeOwnerOrStaff(?User $user, int $ownerId): void
    {
        abort_unless($user !== null, 401);

        if ($user->hasRole(UserRole::SuperAdmin, UserRole::Admin) || $user->id === $ownerId) {
            return;
        }

        abort(403, 'You are not authorized to access this private document.');
    }
}
