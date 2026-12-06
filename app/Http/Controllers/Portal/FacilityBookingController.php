<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\FacilityBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FacilityBookingController extends Controller
{
    public function __construct(private readonly FacilityBookingService $service) {}

    public function store(Request $request): RedirectResponse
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
        $booking = $this->service->createBooking($user, $validated, $request);

        return back()->with('status', "Facility booking {$booking->booking_no} submitted (Estimated Fee: PHP ".number_format((float) $booking->computed_fee, 2).'). Awaiting Admin approval.');
    }
}
