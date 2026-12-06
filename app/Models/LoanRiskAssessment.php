<?php

namespace App\Models;

use App\Enums\RiskLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoanRiskAssessment extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'loan_application_id',
        'ml_model_run_id',
        'input_features_json',
        'default_probability',
        'risk_level',
        'recommended_loan_limit',
        'limit_rule_breakdown_json',
        'shap_base_value',
        'shap_values_json',
        'requested_by',
        'assessed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'risk_level' => RiskLevel::class,
            'input_features_json' => 'array',
            'default_probability' => 'decimal:6',
            'recommended_loan_limit' => 'decimal:2',
            'limit_rule_breakdown_json' => 'array',
            'shap_base_value' => 'decimal:6',
            'shap_values_json' => 'array',
            'assessed_at' => 'datetime',
        ];
    }

    public function loanApplication(): BelongsTo
    {
        return $this->belongsTo(LoanApplication::class);
    }

    public function modelRun(): BelongsTo
    {
        return $this->belongsTo(MlModelRun::class, 'ml_model_run_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function feedbacks(): HasMany
    {
        return $this->hasMany(ShapFeedback::class);
    }
}
