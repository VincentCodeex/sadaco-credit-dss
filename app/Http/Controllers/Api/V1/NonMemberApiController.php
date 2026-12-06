<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MembershipApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\MembershipApplication;
use App\Models\MembershipDocument;
use App\Models\PmesSchedule;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\FacilityBookingService;
use App\Services\PrivateFileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NonMemberApiController extends Controller
{
    public function __construct(
        private readonly FacilityBookingService $bookingService,
        private readonly PrivateFileService $files,
    ) {}

    public function status(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'account_status' => $user->account_status->value,
            'rejection_reason' => $user->rejection_reason,
            'latest_membership_application' => $user->membershipApplications()->with(['documents', 'pmesAttendances.schedule'])->latest()->first(),
        ]);
    }

    public function facilities(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'facilities' => Facility::query()->orderBy('name')->get(),
            'bookings' => $user->facilityBookings()->with(['facility', 'payments'])->latest()->get(),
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

        /** @var User $user */
        $user = $request->user();
        $booking = $this->bookingService->createBooking($user, $validated, $request);

        return response()->json(['message' => 'Facility booking submitted.', 'data' => $booking->load('facility')], 201);
    }

    public function membership(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'membership_fee' => (float) SystemSetting::getValue('membership_fee', 200),
            'initial_share_capital' => (float) SystemSetting::getValue('initial_share_capital', 1000),
            'required_documents' => (array) SystemSetting::getValue('required_membership_documents', []),
            'upcoming_pmes' => PmesSchedule::query()->where('scheduled_at', '>=', now())->orderBy('scheduled_at')->get(),
            'applications' => $user->membershipApplications()->with(['documents', 'pmesAttendances.schedule'])->latest()->get(),
        ]);
    }

    public function storeMembership(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $maxKb = (int) config('sadaco.uploads.max_kb', 5120);
        $mimes = implode(',', (array) config('sadaco.uploads.allowed_mimes', ['pdf', 'jpg', 'jpeg', 'png']));

        $validated = $request->validate([
            'birth_date' => ['required', 'date', 'before:today'],
            'gender' => ['required', 'string', 'max:30'],
            'civil_status' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:255'],
            'barangay' => ['required', 'string', 'max:100'],
            'occupation' => ['required', 'string', 'max:100'],
            'land_tenure' => ['required', 'string', 'max:60'],
            'farm_size_ha' => ['required', 'numeric', 'min:0'],
            'monthly_income' => ['required', 'numeric', 'min:0'],
            'documents' => ['nullable', 'array'],
            'documents.*' => ['file', "mimes:{$mimes}", "max:{$maxKb}"],
        ]);

        $app = DB::transaction(function () use ($user, $validated, $request): MembershipApplication {
            $application = MembershipApplication::query()->create([
                'user_id' => $user->id,
                'application_no' => 'MEM-'.now()->year.'-'.strtoupper(substr(uniqid(), -6)),
                'status' => MembershipApplicationStatus::Submitted,
                'birth_date' => $validated['birth_date'],
                'gender' => $validated['gender'],
                'civil_status' => $validated['civil_status'],
                'address' => $validated['address'],
                'barangay' => $validated['barangay'],
                'occupation' => $validated['occupation'],
                'land_tenure' => $validated['land_tenure'],
                'farm_size_ha' => $validated['farm_size_ha'],
                'monthly_income' => $validated['monthly_income'],
            ]);

            foreach ((array) $request->file('documents', []) as $file) {
                $stored = $this->files->store($file, "membership/{$application->id}");
                MembershipDocument::query()->create([
                    'membership_application_id' => $application->id,
                    'document_type' => 'mobile_upload',
                    ...$stored,
                ]);
            }

            AuditLogger::record('api.non_member.membership.submitted', $user, $application, null, [
                'application_no' => $application->application_no,
            ], $request);

            return $application->load('documents');
        });

        return response()->json(['message' => 'Membership application submitted.', 'data' => $app], 201);
    }
}
