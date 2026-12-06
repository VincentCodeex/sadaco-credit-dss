<?php

namespace App\Http\Controllers\Portal;

use App\Enums\FacilityBookingStatus;
use App\Enums\JobOrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\FacilityBooking;
use App\Models\FacilityPayment;
use App\Models\MaintenanceReport;
use App\Models\OperatorJobOrder;
use App\Models\User;
use App\Notifications\SadacoNotification;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminFacilityController extends Controller
{
    public function decideBooking(Request $request, FacilityBooking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $admin */
        $admin = $request->user();

        $newStatus = $validated['decision'] === 'approved'
            ? FacilityBookingStatus::Approved
            : FacilityBookingStatus::Rejected;

        $booking->update([
            'status' => $newStatus,
            'approved_by' => $admin->id,
            'approved_at' => now(),
            'remarks' => $validated['remarks'] ?? $booking->remarks,
        ]);

        $booking->user->notify(new SadacoNotification(
            'Facility Booking '.ucfirst($validated['decision']),
            "Your booking {$booking->booking_no} ({$booking->facility->name} on {$booking->scheduled_date->format('M d, Y')}) was {$validated['decision']}.",
            'facility',
        ));

        AuditLogger::record('admin.facility_booking.'.$validated['decision'], $admin, $booking, null, $validated, $request);

        return back()->with('status', "Booking {$booking->booking_no} marked as {$validated['decision']}.");
    }

    public function recordPayment(Request $request, FacilityBooking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'or_number' => ['required', 'string', 'max:60'],
            'payment_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $admin */
        $admin = $request->user();

        DB::transaction(function () use ($booking, $validated, $admin, $request): void {
            $payment = FacilityPayment::query()->create([
                'facility_booking_id' => $booking->id,
                'amount' => $validated['amount'],
                'or_number' => trim($validated['or_number']),
                'payment_date' => $validated['payment_date'],
                'recorded_by' => $admin->id,
                'remarks' => $validated['remarks'] ?? null,
            ]);

            $totalPaid = (float) $booking->payments()->sum('amount');
            $paymentStatus = $totalPaid >= (float) $booking->computed_fee ? 'paid' : 'partial';

            $booking->update(['payment_status' => $paymentStatus]);

            AuditLogger::record('admin.facility_payment.recorded', $admin, $payment, null, [
                'booking_no' => $booking->booking_no,
                'amount' => $validated['amount'],
                'or_number' => $validated['or_number'],
                'payment_status' => $paymentStatus,
            ], $request);
        });

        return back()->with('status', "Recorded facility payment (OR# {$validated['or_number']}) for {$booking->booking_no}.");
    }

    public function assignOperator(Request $request, FacilityBooking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'operator_id' => ['required', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $operator = User::query()->findOrFail($validated['operator_id']);
        abort_unless($operator->role === UserRole::MachineOperator, 422, 'Selected user is not a Machine Operator.');

        /** @var User $admin */
        $admin = $request->user();

        DB::transaction(function () use ($booking, $operator, $validated, $admin, $request): void {
            $jobOrder = OperatorJobOrder::query()->updateOrCreate(
                ['facility_booking_id' => $booking->id],
                [
                    'operator_id' => $operator->id,
                    'facility_id' => $booking->facility_id,
                    'assigned_by' => $admin->id,
                    'assigned_at' => now(),
                    'status' => JobOrderStatus::Scheduled,
                    'notes' => $validated['notes'] ?? null,
                ]
            );

            $booking->update(['status' => FacilityBookingStatus::Assigned]);

            $operator->notify(new SadacoNotification(
                'New Machinery Job Order Assigned',
                "{$booking->facility->name} scheduled on {$booking->scheduled_date->format('M d, Y')} at {$booking->operating_location} for client {$booking->user->name}.",
                'job_order',
            ));

            AuditLogger::record('admin.job_order.assigned', $admin, $jobOrder, null, [
                'booking_no' => $booking->booking_no,
                'operator_id' => $operator->id,
            ], $request);
        });

        return back()->with('status', "Assigned {$operator->name} to booking {$booking->booking_no}.");
    }

    public function resolveMaintenance(Request $request, MaintenanceReport $report): RedirectResponse
    {
        $validated = $request->validate([
            'resolution_notes' => ['required', 'string', 'max:1000'],
        ]);

        /** @var User $admin */
        $admin = $request->user();

        $report->update([
            'status' => 'resolved',
            'resolved_by' => $admin->id,
            'resolved_at' => now(),
            'resolution_notes' => trim($validated['resolution_notes']),
        ]);

        AuditLogger::record('admin.maintenance.resolved', $admin, $report, null, $validated, $request);

        return back()->with('status', 'Marked maintenance report as resolved.');
    }
}
