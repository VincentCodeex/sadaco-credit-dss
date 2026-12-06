<?php

namespace App\Services;

use App\Enums\FacilityBookingStatus;
use App\Enums\UserRole;
use App\Models\Facility;
use App\Models\FacilityBooking;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class FacilityBookingService
{
    /**
     * @param  array{facility_id: int, scheduled_date: string, time_slot?: string, operating_location: string, estimated_quantity: float|int, remarks?: string|null}  $data
     */
    public function createBooking(User $user, array $data, ?Request $request = null): FacilityBooking
    {
        $facility = Facility::query()->findOrFail($data['facility_id']);

        if ($facility->status !== 'available') {
            throw ValidationException::withMessages([
                'facility_id' => "{$facility->name} is currently unavailable ({$facility->status}).",
            ]);
        }

        $activeBookingsOnDate = FacilityBooking::query()
            ->where('facility_id', $facility->id)
            ->whereDate('scheduled_date', $data['scheduled_date'])
            ->whereNotIn('status', [FacilityBookingStatus::Rejected->value, FacilityBookingStatus::Cancelled->value])
            ->count();

        if ($activeBookingsOnDate >= (int) $facility->daily_capacity) {
            throw ValidationException::withMessages([
                'scheduled_date' => "{$facility->name} has reached its daily capacity ({$facility->daily_capacity}) on {$data['scheduled_date']}. Please select another date.",
            ]);
        }

        $isMember = $user->role === UserRole::Member;
        $rate = $isMember ? (float) $facility->member_rate : (float) $facility->non_member_rate;
        $quantity = (float) $data['estimated_quantity'];
        $computedFee = round($rate * $quantity, 2);

        $booking = FacilityBooking::query()->create([
            'booking_no' => 'FAC-'.now()->year.'-'.strtoupper(substr(uniqid(), -6)),
            'facility_id' => $facility->id,
            'user_id' => $user->id,
            'booker_type' => $isMember ? UserRole::Member->value : UserRole::NonMember->value,
            'scheduled_date' => $data['scheduled_date'],
            'time_slot' => $data['time_slot'] ?? 'full_day',
            'operating_location' => trim($data['operating_location']),
            'estimated_quantity' => $quantity,
            'rate_applied' => $rate,
            'computed_fee' => $computedFee,
            'status' => FacilityBookingStatus::Pending,
            'payment_status' => 'unpaid',
            'remarks' => $data['remarks'] ?? null,
        ]);

        AuditLogger::record('facility.booking.created', $user, $booking, null, [
            'booking_no' => $booking->booking_no,
            'facility' => $facility->code,
            'computed_fee' => $computedFee,
        ], $request);

        return $booking;
    }
}
