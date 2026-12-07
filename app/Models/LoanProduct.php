<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoanProduct extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'description',
        'interest_rate',
        'interest_type',
        'processing_fee_rate',
        'insurance_rate',
        'retention_rate',
        'savings_deduction_rate',
        'prepaid_interest',
        'requires_facility_usage',
        'max_restructurings',
        'policy_rules_json',
        'other_deductions_json',
        'late_penalty_rate',
        'penalty_grace_days',
        'min_amount',
        'max_amount',
        'min_term_months',
        'max_term_months',
        'cbu_multiplier',
        'cycle_rules_json',
        'risk_limit_multipliers_json',
        'requires_collateral_above',
        'is_active',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'interest_rate' => 'decimal:4',
            'processing_fee_rate' => 'decimal:4',
            'insurance_rate' => 'decimal:4',
            'retention_rate' => 'decimal:4',
            'savings_deduction_rate' => 'decimal:4',
            'prepaid_interest' => 'boolean',
            'requires_facility_usage' => 'boolean',
            'max_restructurings' => 'integer',
            'policy_rules_json' => 'array',
            'late_penalty_rate' => 'decimal:4',
            'min_amount' => 'decimal:2',
            'max_amount' => 'decimal:2',
            'cbu_multiplier' => 'decimal:2',
            'requires_collateral_above' => 'decimal:2',
            'other_deductions_json' => 'array',
            'cycle_rules_json' => 'array',
            'risk_limit_multipliers_json' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function loanApplications(): HasMany
    {
        return $this->hasMany(LoanApplication::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }
}
