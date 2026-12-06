<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MlModelRun extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'model_version',
        'dataset_source',
        'training_samples',
        'test_samples',
        'smote_applied',
        'xgboost_metrics_json',
        'logistic_regression_metrics_json',
        'global_shap_json',
        'feature_schema_json',
        'artifact_path',
        'is_active',
        'trained_by',
        'trained_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'smote_applied' => 'boolean',
            'is_active' => 'boolean',
            'xgboost_metrics_json' => 'array',
            'logistic_regression_metrics_json' => 'array',
            'global_shap_json' => 'array',
            'feature_schema_json' => 'array',
            'trained_at' => 'datetime',
        ];
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trained_by');
    }

    public function riskAssessments(): HasMany
    {
        return $this->hasMany(LoanRiskAssessment::class);
    }
}
