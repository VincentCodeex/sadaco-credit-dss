<?php

namespace App\Models;

use App\Enums\LoanApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LoanApplication extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'application_no',
        'user_id',
        'loan_product_id',
        'requested_amount',
        'term_months',
        'loan_purpose',
        'has_outside_loans',
        'collateral_declared',
        'collateral_description',
        'collateral_estimated_value',
        'verified_income',
        'verified_liabilities',
        'status',
        'approved_amount',
        'decision_remarks',
        'verified_by',
        'verified_at',
        'decided_by',
        'decided_at',
        'encoded_by',
        'maker_name',
        'spouse_name',
        'co_maker_name',
        'co_maker_user_id',
        'land_area_ha',
        'land_tenure',
        'loan_cycle_number',
        'deterministic_ceiling',
        'model_recommended_amount',
        'override_justification',
        'routed_to_board',
        'board_resolution_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => LoanApplicationStatus::class,
            'requested_amount' => 'decimal:2',
            'collateral_estimated_value' => 'decimal:2',
            'verified_income' => 'decimal:2',
            'verified_liabilities' => 'decimal:2',
            'approved_amount' => 'decimal:2',
            'land_area_ha' => 'decimal:2',
            'loan_cycle_number' => 'integer',
            'deterministic_ceiling' => 'decimal:2',
            'model_recommended_amount' => 'decimal:2',
            'has_outside_loans' => 'boolean',
            'collateral_declared' => 'boolean',
            'routed_to_board' => 'boolean',
            'verified_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(LoanApproval::class)->orderBy('step_order');
    }

    public function encoder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'encoded_by');
    }

    public function boardResolution(): BelongsTo
    {
        return $this->belongsTo(BoardResolution::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function loanProduct(): BelongsTo
    {
        return $this->belongsTo(LoanProduct::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(LoanDocument::class);
    }

    public function outsideLoans(): HasMany
    {
        return $this->hasMany(OutsideLoan::class);
    }

    public function commitment(): HasOne
    {
        return $this->hasOne(LoanCommitment::class);
    }

    public function riskAssessments(): HasMany
    {
        return $this->hasMany(LoanRiskAssessment::class);
    }

    public function latestRiskAssessment(): HasOne
    {
        return $this->hasOne(LoanRiskAssessment::class)->latestOfMany('assessed_at');
    }

    public function loan(): HasOne
    {
        return $this->hasOne(Loan::class);
    }
}
