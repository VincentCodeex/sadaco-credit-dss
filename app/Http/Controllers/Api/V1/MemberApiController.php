<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\LoanApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\LoanApplication;
use App\Models\LoanCommitment;
use App\Models\LoanDocument;
use App\Models\LoanProduct;
use App\Models\OutsideLoan;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\FacilityBookingService;
use App\Services\PrivateFileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemberApiController extends Controller
{
    public function __construct(
        private readonly PrivateFileService $files,
        private readonly FacilityBookingService $bookingService,
    ) {}

    public function dashboard(Request $request): JsonResponse
    {
        /** @var User $member */
        $member = $request->user()->load('memberProfile');
        $profile = $member->memberProfile;

        return response()->json([
            'e_passbook' => [
                'member_code' => $profile?->member_code,
                'share_capital_balance' => (float) ($profile?->share_capital_balance ?? 0),
                'cbu_balance' => (float) ($profile?->cbu_balance ?? 0),
                'savings_balance' => (float) ($profile?->savings_balance ?? 0),
            ],
            'current_loan_cycle' => (int) ($profile?->current_loan_cycle ?? 0),
            'current_loan_limit' => (float) ($profile?->current_loan_limit ?? 0),
            'livelihood_reward' => $member->livelihoodRewardCandidates()->with('run:id,period_label')->latest()->first(),
            'unread_notifications_count' => $member->unreadNotifications()->count(),
        ]);
    }

    public function passbook(Request $request): JsonResponse
    {
        /** @var User $member */
        $member = $request->user()->load('memberProfile');

        return response()->json([
            'balances' => [
                'share_capital' => (float) ($member->memberProfile?->share_capital_balance ?? 0),
                'cbu' => (float) ($member->memberProfile?->cbu_balance ?? 0),
                'savings' => (float) ($member->memberProfile?->savings_balance ?? 0),
            ],
            'transactions' => $member->passbookTransactions()->latest('transacted_at')->paginate(20),
        ]);
    }

    public function loans(Request $request): JsonResponse
    {
        /** @var User $member */
        $member = $request->user();

        return response()->json([
            'loan_products' => LoanProduct::query()->where('is_active', true)->orderBy('name')->get(),
            'applications' => $member->loanApplications()->with(['loanProduct', 'outsideLoans'])->latest()->get(),
            'loans' => $member->loans()->with(['loanProduct', 'deductions', 'repaymentSchedules', 'repayments', 'penalties'])->latest()->get(),
        ]);
    }

    public function storeLoan(Request $request): JsonResponse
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
            'outside_loans.*.remaining_balance' => ['required_with:outside_loans', 'numeric', 'min:0'],
            'outside_loans.*.monthly_amortization' => ['required_with:outside_loans', 'numeric', 'min:0'],
            'commitment_file' => ['nullable', 'file', "mimes:{$mimes}", "max:{$maxKb}"],
            'documents' => ['nullable', 'array'],
            'documents.*' => ['file', "mimes:{$mimes}", "max:{$maxKb}"],
        ]);

        $hasOutside = $request->boolean('has_outside_loans') || ! empty($validated['outside_loans']);
        if ($hasOutside && ! $request->hasFile('commitment_file')) {
            return response()->json([
                'message' => 'A signed Loan Commitment / Undertaking Form is required when declaring outside loans.',
            ], 422);
        }

        $app = DB::transaction(function () use ($member, $product, $validated, $hasOutside, $request): LoanApplication {
            $application = LoanApplication::query()->create([
                'application_no' => 'LNAPP-'.now()->year.'-'.strtoupper(substr(uniqid(), -6)),
                'user_id' => $member->id,
                'loan_product_id' => $product->id,
                'requested_amount' => $validated['requested_amount'],
                'term_months' => $validated['term_months'],
                'loan_purpose' => trim($validated['loan_purpose']),
                'has_outside_loans' => $hasOutside,
                'collateral_declared' => $request->boolean('collateral_declared'),
                'collateral_description' => $validated['collateral_description'] ?? null,
                'collateral_estimated_value' => $validated['collateral_estimated_value'] ?? null,
                'status' => LoanApplicationStatus::Submitted,
            ]);

            foreach ((array) ($validated['outside_loans'] ?? []) as $outside) {
                OutsideLoan::query()->create([
                    'loan_application_id' => $application->id,
                    'institution_name' => trim((string) $outside['institution_name']),
                    'original_amount' => (float) ($outside['original_amount'] ?? $outside['remaining_balance']),
                    'remaining_balance' => (float) $outside['remaining_balance'],
                    'monthly_amortization' => (float) $outside['monthly_amortization'],
                ]);
            }

            if ($request->hasFile('commitment_file')) {
                $stored = $this->files->store($request->file('commitment_file'), "loans/{$application->id}/commitment");
                LoanCommitment::query()->create([
                    'loan_application_id' => $application->id,
                    'file_path' => $stored['file_path'],
                    'original_name' => $stored['original_name'],
                    'mime_type' => $stored['mime_type'],
                    'signed_date' => now()->toDateString(),
                ]);
            }

            foreach ((array) $request->file('documents', []) as $file) {
                $stored = $this->files->store($file, "loans/{$application->id}/documents");
                LoanDocument::query()->create([
                    'loan_application_id' => $application->id,
                    'document_type' => 'mobile_upload',
                    ...$stored,
                ]);
            }

            AuditLogger::record('api.member.loan_application.submitted', $member, $application, null, [
                'application_no' => $application->application_no,
            ], $request);

            return $application->load(['loanProduct', 'documents', 'outsideLoans']);
        });

        return response()->json(['message' => 'Loan application submitted.', 'data' => $app], 201);
    }

    public function facilities(Request $request): JsonResponse
    {
        /** @var User $member */
        $member = $request->user();

        return response()->json([
            'facilities' => Facility::query()->orderBy('name')->get(),
            'bookings' => $member->facilityBookings()->with(['facility', 'payments'])->latest()->get(),
        ]);
    }

    public function storeBooking(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'facility_id' => ['required', 'exists:facilities,id'],
            'scheduled_date' => ['required', 'date', 'after_or_equal:today'],
            'time_slot' => ['nullable', 'string', 'max:40'],
            'operating_location' => ['required', 'string', 'max:255'],
            'estimated_quantity' => ['required', 'numeric', 'min:0.1', 'max:10000'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $member */
        $member = $request->user();
        $booking = $this->bookingService->createBooking($member, $validated, $request);

        return response()->json(['message' => 'Facility booking submitted.', 'data' => $booking->load('facility')], 201);
    }

    public function notifications(Request $request): JsonResponse
    {
        return response()->json([
            'notifications' => $request->user()->notifications()->latest()->limit(30)->get(),
        ]);
    }

    public function markNotificationRead(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return response()->json(['message' => 'Notification marked as read.']);
    }
}
