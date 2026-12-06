<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\LoanProduct;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberPortalController extends Controller
{
    public function dashboard(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $user->memberProfile;

        return view('portals.member.dashboard', [
            'user' => $user,
            'profile' => $profile,
            'recentLoans' => $user->loanApplications()->with('loanProduct')->latest()->limit(5)->get(),
            'activeLoans' => $user->loans()->with(['loanProduct', 'repaymentSchedules'])->latest()->limit(5)->get(),
            'recentBookings' => $user->facilityBookings()->with('facility')->latest()->limit(5)->get(),
            'latestReward' => $user->livelihoodRewardCandidates()->with('run')->latest()->first(),
            'notifications' => $user->notifications()->latest()->limit(5)->get(),
        ]);
    }

    public function passbook(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('portals.member.passbook', [
            'profile' => $user->memberProfile,
            'transactions' => $user->passbookTransactions()->latest('transacted_at')->paginate(15),
        ]);
    }

    public function loans(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('portals.member.loans', [
            'profile' => $user->memberProfile,
            'loanProducts' => LoanProduct::query()->where('is_active', true)->orderBy('name')->get(),
            'applications' => $user->loanApplications()->with('loanProduct')->latest()->paginate(10),
            'loans' => $user->loans()->with(['loanProduct', 'deductions', 'repaymentSchedules'])->latest()->get(),
        ]);
    }

    public function facilities(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('portals.member.facilities', [
            'facilities' => Facility::query()->orderBy('name')->get(),
            'bookings' => $user->facilityBookings()->with(['facility', 'payments'])->latest()->paginate(10),
        ]);
    }

    public function membership(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('portals.member.membership', [
            'profile' => $user->memberProfile,
            'applications' => $user->membershipApplications()->with(['documents', 'pmesAttendances.schedule'])->latest()->get(),
            'pledges' => $user->annualSharePledges()->with('shareCertificate')->latest('pledge_year')->get(),
        ]);
    }

    public function profile(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('portals.member.profile', [
            'user' => $user,
            'profile' => $user->memberProfile,
            'notifications' => $user->notifications()->latest()->paginate(12),
        ]);
    }
}
