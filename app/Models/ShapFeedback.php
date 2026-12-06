<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShapFeedback extends Model
{
    protected $table = 'shap_feedbacks';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'loan_risk_assessment_id',
        'user_id',
        'clarity_rating',
        'usefulness_rating',
        'comments',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(LoanRiskAssessment::class, 'loan_risk_assessment_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
