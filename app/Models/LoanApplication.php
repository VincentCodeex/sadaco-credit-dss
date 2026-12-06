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
            'has_outside_loans' => 'boolean',
            'collateral_declared' => 'boolean',
            'verified_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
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
