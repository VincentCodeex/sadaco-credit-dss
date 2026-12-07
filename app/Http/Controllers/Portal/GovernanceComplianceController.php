<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\GovernanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GovernanceComplianceController extends Controller
{
    public function __construct(
        private readonly GovernanceService $governance,
    ) {}

    public function caprPack(Request $request): JsonResponse
    {
        $year = (int) $request->integer('fiscal_year', (int) now()->format('Y'));

        return response()->json($this->governance->caprCompliancePack($year));
    }
}
