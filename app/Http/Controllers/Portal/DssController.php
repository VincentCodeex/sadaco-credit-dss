<?php

namespace App\Http\Controllers\Portal;

use App\Exceptions\DssUnavailableException;
use App\Http\Controllers\Controller;
use App\Models\LoanApplication;
use App\Models\LoanRiskAssessment;
use App\Models\ShapFeedback;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\DssClientService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DssController extends Controller
{
    public function __construct(private readonly DssClientService $dss) {}

    public function assessApplication(Request $request, LoanApplication $application): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        try {
            $assessment = $this->dss->assessLoanApplication($application, $admin);
        } catch (DssUnavailableException $e) {
            return back()->with('error', $e->getMessage());
        }

        $probPct = number_format(((float) $assessment->default_probability) * 100, 1);
        $limitFmt = number_format((float) $assessment->recommended_loan_limit, 2);

        return back()->with(
            'status',
            "XGBoost + SHAP assessment completed for {$application->application_no}: ".strtoupper($assessment->risk_level->value)." risk ({$probPct}%), Recommended Limit PHP {$limitFmt}. Final approval stays with Admin."
        );
    }

    public function retrainFromCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'dataset_csv' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $file = $request->file('dataset_csv');
        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            return back()->with('error', 'Unable to read uploaded CSV file.');
        }

        $headers = fgetcsv($handle);
        if (! is_array($headers) || count($headers) < 2) {
            fclose($handle);

            return back()->with('error', 'Uploaded CSV has no valid header row.');
        }

        $headers = array_map(fn ($h): string => trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $h)), $headers);
        if (! in_array('defaulted', $headers, true)) {
            fclose($handle);

            return back()->with('error', "CSV must contain the target column 'defaulted' (0 = paid, 1 = defaulted). Download the template for exact headers.");
        }

        $records = [];
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) !== count($headers)) {
                continue;
            }
            $assoc = array_combine($headers, $row);
            if ($assoc !== false) {
                $records[] = $assoc;
            }
        }
        fclose($handle);

        /** @var User $superAdmin */
        $superAdmin = $request->user();

        try {
            $run = $this->dss->retrain($superAdmin, 'sadaco_historical', $records);
        } catch (DssUnavailableException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', "Retrained XGBoost model ({$run->model_version}) on ".count($records).' real SADACO CSV records.');
    }

    public function retrainFromDatabase(Request $request): RedirectResponse
    {
        /** @var User $superAdmin */
        $superAdmin = $request->user();
        $records = $this->dss->exportCompletedLoansFromDatabase();

        if (count($records) < 30) {
            return back()->with('error', 'Only '.count($records).' completed/defaulted SADACO loans exist in MySQL (at least 30 required). Upload a historical SADACO CSV or wait for more completed repayments.');
        }

        try {
            $run = $this->dss->retrain($superAdmin, 'sadaco_historical', $records);
        } catch (DssUnavailableException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', "Retrained XGBoost model ({$run->model_version}) using ".count($records).' SADACO MySQL loan outcomes.');
    }

    public function retrainSyntheticDev(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'synthetic_samples' => ['nullable', 'integer', 'min:150', 'max:3000'],
        ]);

        /** @var User $superAdmin */
        $superAdmin = $request->user();

        try {
            $run = $this->dss->retrain(
                $superAdmin,
                'synthetic_dev',
                null,
                (int) ($validated['synthetic_samples'] ?? 600),
            );
        } catch (DssUnavailableException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', "Retrained DEVELOPMENT-ONLY synthetic model ({$run->model_version}). Do not present synthetic metrics as real SADACO findings.");
    }

    public function downloadCsvTemplate(): StreamedResponse
    {
        $headers = [
            'cbu_balance',
            'savings_balance',
            'share_capital_balance',
            'monthly_income',
            'liabilities',
            'outside_loans_balance',
            'farm_size_ha',
            'loan_cycle',
            'past_completed_loans',
            'past_late_payments',
            'requested_amount',
            'term_months',
            'debt_to_income_ratio',
            'land_tenure',
            'loan_type',
            'defaulted',
        ];

        $sampleRows = [
            [12000, 5000, 3000, 28000, 2000, 0, 2.5, 2, 2, 0, 25000, 6, 0.0119, 'owned', 'agricultural', 0],
            [2500, 500, 1000, 11000, 18000, 15000, 0.75, 0, 0, 3, 35000, 12, 0.2727, 'tenant', 'microfinance', 1],
        ];

        return response()->streamDownload(function () use ($headers, $sampleRows): void {
            $out = fopen('php://output', 'w');
            if ($out !== false) {
                fputcsv($out, $headers);
                foreach ($sampleRows as $row) {
                    fputcsv($out, $row);
                }
                fclose($out);
            }
        }, 'sadaco_historical_template.csv', ['Content-Type' => 'text/csv']);
    }

    public function storeShapFeedback(Request $request, LoanRiskAssessment $assessment): RedirectResponse
    {
        $validated = $request->validate([
            'clarity_rating' => ['required', 'integer', 'min:1', 'max:5'],
            'usefulness_rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comments' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $feedback = ShapFeedback::query()->updateOrCreate(
            [
                'loan_risk_assessment_id' => $assessment->id,
                'user_id' => $actor->id,
            ],
            [
                'clarity_rating' => (int) $validated['clarity_rating'],
                'usefulness_rating' => (int) $validated['usefulness_rating'],
                'comments' => $validated['comments'] ?? null,
            ]
        );

        AuditLogger::record('dss.shap_feedback.submitted', $actor, $feedback, null, $validated, $request);

        return back()->with('status', 'Recorded your SHAP explanation clarity & usefulness rating (Objective 8.4).');
    }
}
