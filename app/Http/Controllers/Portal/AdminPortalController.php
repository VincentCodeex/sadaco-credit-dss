<?php

namespace App\Http\Controllers\Portal;

use App\Enums\AccountStatus;
use App\Enums\FacilityBookingStatus;
use App\Enums\LoanApplicationStatus;
use App\Enums\LoanStatus;
use App\Enums\MembershipApplicationStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\DemandLetter;
use App\Models\Facility;
use App\Models\FacilityBooking;
use App\Models\LivelihoodRewardCandidate;
use App\Models\Loan;
use App\Models\LoanApplication;
use App\Models\MaintenanceReport;
use App\Models\MemberProfile;
use App\Models\MembershipApplication;
use App\Models\OperatorJobOrder;
use App\Models\PmesSchedule;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminPortalController extends Controller
{
    public function dashboard(): View
    {
        return view('portals.admin.dashboard', [
            'stats' => [
                'pending_registrations' => User::query()
                    ->whereIn('role', [UserRole::NonMember, UserRole::Member])
                    ->where('account_status', AccountStatus::Pending)
                    ->count(),
                'pending_memberships' => MembershipApplication::query()->whereNotIn('status', [MembershipApplicationStatus::Approved, MembershipApplicationStatus::Rejected])->count(),
                'pending_loans' => LoanApplication::query()->whereIn('status', [LoanApplicationStatus::Submitted, LoanApplicationStatus::UnderVerification, LoanApplicationStatus::Verified, LoanApplicationStatus::Assessed])->count(),
                'overdue_loans' => Loan::query()->where('status', LoanStatus::Overdue)->count(),
                'pending_bookings' => FacilityBooking::query()->where('status', FacilityBookingStatus::Pending)->count(),
                'open_maintenance' => MaintenanceReport::query()->where('status', '!=', 'resolved')->count(),
            ],
            'recentLoanApplications' => LoanApplication::query()
                ->with(['user', 'loanProduct', 'latestRiskAssessment'])
                ->latest()
                ->limit(6)
                ->get(),
            'upcomingPmes' => PmesSchedule::query()
                ->where('scheduled_at', '>=', now())
                ->orderBy('scheduled_at')
                ->limit(5)
                ->get(),
        ]);
    }

    public function registrations(Request $request): View
    {
        $status = trim((string) $request->query('status', 'pending'));

        $registrations = User::query()
            ->whereIn('role', [UserRole::NonMember, UserRole::Member])
            ->when($status !== 'all', fn ($q) => $q->where('account_status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('portals.admin.registrations', [
            'registrations' => $registrations,
            'selectedStatus' => $status,
        ]);
    }

    public function membership(): View
    {
        return view('portals.admin.membership', [
            'applications' => MembershipApplication::query()
                ->with(['user', 'documents', 'pmesAttendances.schedule'])
                ->latest()
                ->paginate(12),
            'pmesSchedules' => PmesSchedule::query()->latest('scheduled_at')->limit(15)->get(),
        ]);
    }

    public function members(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $members = MemberProfile::query()
            ->with(['user.annualSharePledges.shareCertificate'])
            ->when($search !== '', fn ($q) => $q->where('member_code', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('portals.admin.members', [
            'members' => $members,
            'search' => $search,
        ]);
    }

    public function loans(): View
    {
        return view('portals.admin.loans', [
            'applications' => LoanApplication::query()
                ->with(['user.memberProfile', 'loanProduct', 'documents', 'outsideLoans', 'commitment', 'latestRiskAssessment'])
                ->latest()
                ->paginate(12),
            'activeLoans' => Loan::query()
                ->with(['user', 'loanProduct', 'deductions', 'repaymentSchedules', 'demandLetters'])
                ->latest()
                ->limit(15)
                ->get(),
            'demandLettersCount' => DemandLetter::query()->count(),
        ]);
    }

    public function facilities(): View
    {
        return view('portals.admin.facilities', [
            'bookings' => FacilityBooking::query()->with(['facility', 'user', 'payments', 'jobOrder.operator'])->latest()->paginate(12),
            'facilities' => Facility::query()->orderBy('name')->get(),
            'operators' => User::query()->where('role', UserRole::MachineOperator)->where('account_status', AccountStatus::Active)->orderBy('name')->get(),
            'jobOrdersCount' => OperatorJobOrder::query()->count(),
            'openMaintenance' => MaintenanceReport::query()->with(['facility', 'operator'])->where('status', '!=', 'resolved')->latest('reported_at')->limit(10)->get(),
        ]);
    }

    public function livelihood(): View
    {
        return view('portals.admin.livelihood', [
            'candidates' => LivelihoodRewardCandidate::query()
                ->with(['user.memberProfile', 'run'])
                ->latest()
                ->paginate(15),
        ]);
    }

    public function reports(): View
    {
        return view('portals.admin.reports', [
            'metrics' => [
                'members_count' => MemberProfile::query()->count(),
                'total_share_capital' => (float) MemberProfile::query()->sum('share_capital_balance'),
                'total_cbu' => (float) MemberProfile::query()->sum('cbu_balance'),
                'total_savings' => (float) MemberProfile::query()->sum('savings_balance'),
                'loans_disbursed_count' => Loan::query()->whereNotNull('disbursed_at')->count(),
                'total_principal_disbursed' => (float) Loan::query()->whereNotNull('disbursed_at')->sum('principal_amount'),
                'total_outstanding' => (float) Loan::query()->whereIn('status', [LoanStatus::Active, LoanStatus::Overdue])->sum('outstanding_balance'),
                'facility_bookings_count' => FacilityBooking::query()->count(),
            ],
        ]);
    }
}
