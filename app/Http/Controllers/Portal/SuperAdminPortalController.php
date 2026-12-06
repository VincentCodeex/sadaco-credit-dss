<?php

namespace App\Http\Controllers\Portal;

use App\Enums\AccountStatus;
use App\Enums\LoanStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Facility;
use App\Models\FacilityBooking;
use App\Models\LivelihoodRewardCriteria;
use App\Models\LivelihoodRewardRun;
use App\Models\Loan;
use App\Models\LoanProduct;
use App\Models\LoanRiskAssessment;
use App\Models\MemberProfile;
use App\Models\MlModelRun;
use App\Models\ShapFeedback;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\DssClientService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SuperAdminPortalController extends Controller
{
    public function __construct(private readonly DssClientService $dss) {}

    public function dashboard(): View
    {
        return view('portals.super-admin.dashboard', [
            'stats' => [
                'total_users' => User::query()->count(),
                'active_members' => User::query()->where('role', UserRole::Member)->where('account_status', AccountStatus::Active)->count(),
                'pending_accounts' => User::query()->where('account_status', AccountStatus::Pending)->count(),
                'loan_products' => LoanProduct::query()->where('is_active', true)->count(),
                'facilities' => Facility::query()->count(),
                'assessments' => LoanRiskAssessment::query()->count(),
            ],
            'activeModel' => MlModelRun::query()->where('is_active', true)->latest('trained_at')->first(),
            'recentAudits' => AuditLog::query()->with('user')->latest('created_at')->limit(8)->get(),
        ]);
    }

    public function users(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $role = trim((string) $request->query('role', ''));

        $users = User::query()
            ->when($search !== '', fn ($query) => $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->when($role !== '', fn ($query) => $query->where('role', $role))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('portals.super-admin.users', [
            'users' => $users,
            'search' => $search,
            'selectedRole' => $role,
            'roles' => UserRole::cases(),
        ]);
    }

    public function config(): View
    {
        return view('portals.super-admin.config', [
            'settings' => SystemSetting::query()->orderBy('group')->orderBy('key')->get(),
            'loanProducts' => LoanProduct::query()->orderBy('name')->get(),
            'facilities' => Facility::query()->orderBy('name')->get(),
        ]);
    }

    public function dss(): View
    {
        return view('portals.super-admin.dss', [
            'mlHealth' => $this->dss->health(),
            'activeRun' => MlModelRun::query()->where('is_active', true)->latest('trained_at')->first(),
            'completedDbLoansCount' => Loan::query()->whereIn('status', [LoanStatus::FullyPaid->value, LoanStatus::Defaulted->value])->count(),
            'modelRuns' => MlModelRun::query()->with('trainer')->latest('trained_at')->paginate(10),
            'assessments' => LoanRiskAssessment::query()
                ->with(['loanApplication.user', 'loanApplication.loanProduct', 'modelRun', 'feedbacks'])
                ->latest('assessed_at')
                ->limit(15)
                ->get(),
            'shapFeedbackStats' => [
                'count' => ShapFeedback::query()->count(),
                'avg_clarity' => round((float) (ShapFeedback::query()->avg('clarity_rating') ?? 0), 2),
                'avg_usefulness' => round((float) (ShapFeedback::query()->avg('usefulness_rating') ?? 0), 2),
                'recent' => ShapFeedback::query()->with(['user', 'assessment.loanApplication'])->latest()->limit(6)->get(),
            ],
        ]);
    }

    public function livelihood(): View
    {
        return view('portals.super-admin.livelihood', [
            'criteriaList' => LivelihoodRewardCriteria::query()->latest()->get(),
            'runs' => LivelihoodRewardRun::query()->with('runner')->latest('run_at')->paginate(10),
        ]);
    }

    public function reports(): View
    {
        return view('portals.super-admin.reports', [
            'summary' => [
                'members' => MemberProfile::query()->count(),
                'total_share_capital' => (float) MemberProfile::query()->sum('share_capital_balance'),
                'total_cbu' => (float) MemberProfile::query()->sum('cbu_balance'),
                'total_savings' => (float) MemberProfile::query()->sum('savings_balance'),
                'active_loans_count' => Loan::query()->whereIn('status', [LoanStatus::Active, LoanStatus::Overdue])->count(),
                'outstanding_portfolio' => (float) Loan::query()->whereIn('status', [LoanStatus::Active, LoanStatus::Overdue])->sum('outstanding_balance'),
                'facility_bookings' => FacilityBooking::query()->count(),
            ],
        ]);
    }

    public function audit(Request $request): View
    {
        $action = trim((string) $request->query('action', ''));

        $logs = AuditLog::query()
            ->with('user')
            ->when($action !== '', fn ($q) => $q->where('action', 'like', "%{$action}%"))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('portals.super-admin.audit', [
            'logs' => $logs,
            'actionFilter' => $action,
        ]);
    }
}
