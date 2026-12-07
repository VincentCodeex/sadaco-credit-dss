<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\LoanProduct;
use App\Services\CapitalLedgerService;
use App\Services\LoanCalculatorService;
use App\Services\LoanEligibilityService;
use App\Services\MembershipRuleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BylawsComplianceController extends Controller
{
    public function __construct(
        private readonly MembershipRuleService $membershipRules,
        private readonly CapitalLedgerService $capitalLedger,
        private readonly LoanEligibilityService $loanEligibility,
        private readonly LoanCalculatorService $loanCalculator,
    ) {}

    public function standing(Request $request): JsonResponse
    {
        $user = $request->user();
        $year = (int) $request->integer('fiscal_year', (int) now()->format('Y'));

        return response()->json([
            'good_standing' => $this->membershipRules->evaluateGoodStanding($user),
            'cbu_status' => $this->capitalLedger->evaluateAnnualCbuStatus($user, $year),
        ]);
    }

    public function loanPreview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'loan_product_code' => ['required', 'string', 'exists:loan_products,code'],
            'requested_amount' => ['required', 'numeric', 'min:1'],
            'term_months' => ['required', 'integer', 'min:1', 'max:24'],
            'land_area_ha' => ['nullable', 'numeric', 'min:0'],
            'land_tenure' => ['nullable', 'string'],
        ]);

        $user = $request->user();
        $product = LoanProduct::query()->where('code', $validated['loan_product_code'])->firstOrFail();

        $this->loanEligibility->assertNotDisqualifiedByPastDue($user);

        $ceilingInfo = $this->loanEligibility->computeDeterministicCeiling($user, $product, [
            'land_area_ha' => $validated['land_area_ha'] ?? null,
            'land_tenure' => $validated['land_tenure'] ?? null,
        ]);

        $clamped = $this->loanEligibility->clampWithModelRecommendation(
            (float) $validated['requested_amount'],
            $ceilingInfo['ceiling']
        );

        $calculation = $this->loanCalculator->calculate(
            $product,
            $clamped['capped_amount'],
            (int) $validated['term_months']
        );

        return response()->json([
            'ceiling' => $ceilingInfo,
            'clamping' => $clamped,
            'calculation' => $calculation,
        ]);
    }
}
