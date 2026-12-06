<?php

namespace App\Http\Controllers\Portal;

use App\Enums\JobOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OperatorPortalController extends Controller
{
    public function dashboard(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('portals.operator.dashboard', [
            'stats' => [
                'scheduled' => $user->assignedJobOrders()->where('status', JobOrderStatus::Scheduled)->count(),
                'in_progress' => $user->assignedJobOrders()->where('status', JobOrderStatus::InProgress)->count(),
                'completed' => $user->assignedJobOrders()->where('status', JobOrderStatus::Completed)->count(),
                'open_maintenance' => $user->maintenanceReports()->where('status', '!=', 'resolved')->count(),
            ],
            'activeJobs' => $user->assignedJobOrders()
                ->with(['facility', 'booking.user', 'workOutputs'])
                ->whereIn('status', [JobOrderStatus::Scheduled, JobOrderStatus::InProgress])
                ->latest('assigned_at')
                ->limit(8)
                ->get(),
        ]);
    }

    public function jobs(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('portals.operator.jobs', [
            'jobs' => $user->assignedJobOrders()
                ->with(['facility', 'booking.user', 'workOutputs'])
                ->whereIn('status', [JobOrderStatus::Scheduled, JobOrderStatus::InProgress])
                ->latest('assigned_at')
                ->paginate(12),
        ]);
    }

    public function history(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('portals.operator.history', [
            'completedJobs' => $user->assignedJobOrders()
                ->with(['facility', 'booking.user', 'workOutputs'])
                ->where('status', JobOrderStatus::Completed)
                ->latest('completed_at')
                ->paginate(12),
        ]);
    }

    public function maintenance(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('portals.operator.maintenance', [
            'facilities' => Facility::query()->orderBy('name')->get(),
            'reports' => $user->maintenanceReports()->with('facility')->latest('reported_at')->paginate(12),
        ]);
    }
}
