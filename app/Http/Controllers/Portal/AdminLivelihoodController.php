<?php

namespace App\Http\Controllers\Portal;

use App\Enums\LivelihoodReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\LivelihoodRewardCandidate;
use App\Models\User;
use App\Notifications\SadacoNotification;
use App\Services\AuditLogger;
use App\Services\LivelihoodRewardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminLivelihoodController extends Controller
{
    public function runEvaluation(Request $request, LivelihoodRewardService $service): RedirectResponse
    {
        $validated = $request->validate([
            'period_label' => ['required', 'string', 'max:80'],
        ]);

        /** @var User $admin */
        $admin = $request->user();
        $run = $service->evaluateMembers(trim($validated['period_label']), $admin);

        return back()->with('status', "Evaluation '{$run->period_label}' completed: {$run->total_qualified} of {$run->total_evaluated} Members identified for review.");
    }

    public function reviewCandidate(Request $request, LivelihoodRewardCandidate $candidate): RedirectResponse
    {
        $validated = $request->validate([
            'review_status' => ['required', Rule::enum(LivelihoodReviewStatus::class)],
            'review_remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User $admin */
        $admin = $request->user();
        $status = LivelihoodReviewStatus::from($validated['review_status']);

        $candidate->update([
            'review_status' => $status,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
            'review_remarks' => $validated['review_remarks'] ?? null,
        ]);

        if ($status === LivelihoodReviewStatus::Approved) {
            $candidate->user->notify(new SadacoNotification(
                'Livelihood Reward Approved',
                "Congratulations! SADACO has approved your Livelihood Reward eligibility for period {$candidate->run->period_label}.",
                'livelihood',
            ));
        }

        AuditLogger::record('admin.livelihood.reviewed', $admin, $candidate, null, $validated, $request);

        return back()->with('status', "Updated Livelihood Reward review for {$candidate->user->name}.");
    }
}
