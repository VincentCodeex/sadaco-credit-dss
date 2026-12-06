<?php

namespace App\Http\Controllers\Portal;

use App\Enums\LoanApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\LoanApplication;
use App\Models\LoanCommitment;
use App\Models\LoanDocument;
use App\Models\LoanProduct;
use App\Models\OutsideLoan;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PrivateFileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemberLoanController extends Controller
{
    public function __construct(private readonly PrivateFileService $files) {}

    public function store(Request $request): RedirectResponse
    {
        /** @var User $member */
        $member = $request->user();

        $maxKb = (int) config('sadaco.uploads.max_kb', 5120);
        $mimes = implode(',', (array) config('sadaco.uploads.allowed_mimes', ['pdf', 'jpg', 'jpeg', 'png']));

        $product = LoanProduct::query()->where('is_active', true)->findOrFail($request->input('loan_product_id'));

        $validated = $request->validate([
            'loan_product_id' => ['required', 'exists:loan_products,id'],
            'requested_amount' => ['required', 'numeric', "min:{$product->min_amount}", "max:{$product->max_amount}"],
            'term_months' => ['required', 'integer', "min:{$product->min_term_months}", "max:{$product->max_term_months}"],
            'loan_purpose' => ['required', 'string', 'max:1000'],
            'has_outside_loans' => ['sometimes', 'boolean'],
            'collateral_declared' => ['sometimes', 'boolean'],
            'collateral_description' => ['nullable', 'string', 'max:500'],
            'collateral_estimated_value' => ['nullable', 'numeric', 'min:0'],
            'outside_loans' => ['nullable', 'array'],
            'outside_loans.*.institution_name' => ['required_with:outside_loans', 'string', 'max:150'],
            'outside_loans.*.loan_type' => ['nullable', 'string', 'max:80'],
            'outside_loans.*.original_amount' => ['nullable', 'numeric', 'min:0'],
            'outside_loans.*.remaining_balance' => ['required_with:outside_loans', 'numeric', 'min:0'],
            'outside_loans.*.monthly_amortization' => ['required_with:outside_loans', 'numeric', 'min:0'],
            'commitment_file' => ['nullable', 'file', "mimes:{$mimes}", "max:{$maxKb}"],
            'documents' => ['nullable', 'array'],
            'documents.*' => ['file', "mimes:{$mimes}", "max:{$maxKb}"],
            'document_types' => ['nullable', 'array'],
            'document_types.*' => ['string', 'max:60'],
        ]);

        $hasOutsideLoans = $request->boolean('has_outside_loans') || ! empty($validated['outside_loans']);

        if ($hasOutsideLoans && ! $request->hasFile('commitment_file')) {
            return back()
                ->withInput()
                ->withErrors(['commitment_file' => 'SADACO requires a signed Loan Commitment / Undertaking Form when declaring outside loans.']);
        }

        if ($product->requires_collateral_above !== null
            && (float) $validated['requested_amount'] > (float) $product->requires_collateral_above
            && ! $request->boolean('collateral_declared')) {
            return back()
                ->withInput()
                ->withErrors(['collateral_declared' => 'Collateral declaration is required for loans above PHP '.number_format((float) $product->requires_collateral_above, 2).'.']);
        }

        $application = DB::transaction(function () use ($member, $product, $validated, $hasOutsideLoans, $request): LoanApplication {
            $app = LoanApplication::query()->create([
                'application_no' => 'LNAPP-'.now()->year.'-'.strtoupper(substr(uniqid(), -6)),
                'user_id' => $member->id,
                'loan_product_id' => $product->id,
                'requested_amount' => $validated['requested_amount'],
                'term_months' => $validated['term_months'],
                'loan_purpose' => trim($validated['loan_purpose']),
                'has_outside_loans' => $hasOutsideLoans,
                'collateral_declared' => $request->boolean('collateral_declared'),
                'collateral_description' => $validated['collateral_description'] ?? null,
                'collateral_estimated_value' => $validated['collateral_estimated_value'] ?? null,
                'status' => LoanApplicationStatus::Submitted,
            ]);

            foreach ((array) ($validated['outside_loans'] ?? []) as $outside) {
                OutsideLoan::query()->create([
                    'loan_application_id' => $app->id,
                    'institution_name' => trim((string) $outside['institution_name']),
                    'loan_type' => $outside['loan_type'] ?? null,
                    'original_amount' => (float) ($outside['original_amount'] ?? $outside['remaining_balance']),
                    'remaining_balance' => (float) $outside['remaining_balance'],
                    'monthly_amortization' => (float) $outside['monthly_amortization'],
                    'status' => 'active',
                ]);
            }

            if ($request->hasFile('commitment_file')) {
                $stored = $this->files->store($request->file('commitment_file'), "loans/{$app->id}/commitment");
                LoanCommitment::query()->create([
                    'loan_application_id' => $app->id,
                    'file_path' => $stored['file_path'],
                    'original_name' => $stored['original_name'],
                    'mime_type' => $stored['mime_type'],
                    'signed_date' => now()->toDateString(),
                ]);
            }

            $types = (array) $request->input('document_types', []);
            foreach ((array) $request->file('documents', []) as $index => $file) {
                $stored = $this->files->store($file, "loans/{$app->id}/documents");
                LoanDocument::query()->create([
                    'loan_application_id' => $app->id,
                    'document_type' => (string) ($types[$index] ?? 'supporting_document'),
                    ...$stored,
                ]);
            }

            AuditLogger::record('member.loan_application.submitted', $member, $app, null, [
                'application_no' => $app->application_no,
                'product' => $product->code,
                'requested_amount' => $app->requested_amount,
            ], $request);

            return $app;
        });

        return back()->with('status', "Loan application {$application->application_no} submitted for Admin verification.");
    }
}
