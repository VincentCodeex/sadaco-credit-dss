<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\PmesSchedule;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NonMemberPortalController extends Controller
{
    public function dashboard(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('portals.non-member.dashboard', [
            'user' => $user,
            'facilities' => Facility::query()->orderBy('name')->get(),
            'bookings' => $user->facilityBookings()->with('facility')->latest()->limit(5)->get(),
            'latestMembershipApp' => $user->membershipApplications()->with('pmesAttendances.schedule')->latest()->first(),
        ]);
    }

    public function facilities(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('portals.non-member.facilities', [
            'facilities' => Facility::query()->orderBy('name')->get(),
            'bookings' => $user->facilityBookings()->with(['facility', 'payments'])->latest()->paginate(10),
        ]);
    }

    public function membership(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('portals.non-member.membership', [
            'applications' => $user->membershipApplications()->with(['documents', 'pmesAttendances.schedule'])->latest()->get(),
            'requiredDocuments' => (array) SystemSetting::getValue('required_membership_documents', []),
            'membershipFee' => (float) SystemSetting::getValue('membership_fee', 200),
            'initialShareCapital' => (float) SystemSetting::getValue('initial_share_capital', 1000),
            'upcomingPmes' => PmesSchedule::query()->where('scheduled_at', '>=', now())->orderBy('scheduled_at')->limit(5)->get(),
        ]);
    }
}
