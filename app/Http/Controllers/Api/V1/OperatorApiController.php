<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\FacilityBookingStatus;
use App\Enums\JobOrderStatus;
use App\Http\Controllers\Controller;
use App\Models\JobWorkOutput;
use App\Models\MaintenanceReport;
use App\Models\OperatorJobOrder;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OperatorApiController extends Controller
{
    public function jobs(Request $request): JsonResponse
    {
        /** @var User $operator */
        $operator = $request->user();

        return response()->json([
            'jobs' => $operator->assignedJobOrders()
                ->with(['facility', 'booking.user:id,name,phone', 'workOutputs'])
                ->whereIn('status', [JobOrderStatus::Scheduled, JobOrderStatus::InProgress])
                ->latest('assigned_at')
                ->get(),
        ]);
    }

    public function updateStatus(Request $request, OperatorJobOrder $jobOrder): JsonResponse
    {
        /** @var User $operator */
        $operator = $request->user();
        abort_unless($jobOrder->operator_id === $operator->id, 403);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(JobOrderStatus::class)],
        ]);

        $newStatus = JobOrderStatus::from($validated['status']);

        DB::transaction(function () use ($jobOrder, $newStatus, $operator, $request): void {
            $updates = ['status' => $newStatus];
            if ($newStatus === JobOrderStatus::InProgress && $jobOrder->started_at === null) {
                $updates['started_at'] = now();
            }
            if ($newStatus === JobOrderStatus::Completed) {
                $updates['completed_at'] = now();
            }

            $jobOrder->update($updates);

            $bookingStatus = match ($newStatus) {
                JobOrderStatus::Scheduled => FacilityBookingStatus::Assigned,
                JobOrderStatus::InProgress => FacilityBookingStatus::InProgress,
                JobOrderStatus::Completed => FacilityBookingStatus::Completed,
            };
            $jobOrder->booking->update(['status' => $bookingStatus]);

            AuditLogger::record('api.operator.job.status_updated', $operator, $jobOrder, null, ['status' => $newStatus->value], $request);
        });

        return response()->json(['message' => 'Job status updated.', 'data' => $jobOrder->fresh()]);
    }

    public function recordOutput(Request $request, OperatorJobOrder $jobOrder): JsonResponse
    {
        /** @var User $operator */
        $operator = $request->user();
        abort_unless($jobOrder->operator_id === $operator->id, 403);

        $validated = $request->validate([
            'output_metric' => ['required', Rule::in(['hectares_tilled', 'sacks_threshed', 'sacks_sun_dried', 'kg_rice_milled', 'trips_completed'])],
            'quantity' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $output = JobWorkOutput::query()->create([
            'operator_job_order_id' => $jobOrder->id,
            'output_metric' => $validated['output_metric'],
            'quantity' => $validated['quantity'],
            'remarks' => $validated['remarks'] ?? null,
            'recorded_by' => $operator->id,
            'recorded_at' => now(),
        ]);

        AuditLogger::record('api.operator.work_output.recorded', $operator, $output, null, $validated, $request);

        return response()->json(['message' => 'Work output recorded.', 'data' => $output], 201);
    }

    public function history(Request $request): JsonResponse
    {
        /** @var User $operator */
        $operator = $request->user();

        return response()->json([
            'completed_jobs' => $operator->assignedJobOrders()
                ->with(['facility', 'booking.user:id,name', 'workOutputs'])
                ->where('status', JobOrderStatus::Completed)
                ->latest('completed_at')
                ->paginate(20),
        ]);
    }

    public function storeMaintenance(Request $request): JsonResponse
    {
        /** @var User $operator */
        $operator = $request->user();

        $validated = $request->validate([
            'facility_id' => ['required', 'exists:facilities,id'],
            'severity' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'description' => ['required', 'string', 'max:1500'],
        ]);

        $report = MaintenanceReport::query()->create([
            'facility_id' => $validated['facility_id'],
            'operator_id' => $operator->id,
            'severity' => $validated['severity'],
            'description' => trim($validated['description']),
            'status' => 'open',
            'reported_at' => now(),
        ]);

        AuditLogger::record('api.operator.maintenance.reported', $operator, $report, null, $validated, $request);

        return response()->json(['message' => 'Maintenance report submitted.', 'data' => $report], 201);
    }
}
