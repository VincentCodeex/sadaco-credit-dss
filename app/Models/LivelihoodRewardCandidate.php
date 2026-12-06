<?php

namespace App\Models;

use App\Enums\LivelihoodReviewStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LivelihoodRewardCandidate extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'livelihood_reward_run_id',
        'user_id',
        'is_eligible',
        'score',
        'criteria_evaluation_json',
        'review_status',
        'reviewed_by',
        'reviewed_at',
        'review_remarks',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_eligible' => 'boolean',
            'score' => 'decimal:2',
            'criteria_evaluation_json' => 'array',
            'review_status' => LivelihoodReviewStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(LivelihoodRewardRun::class, 'livelihood_reward_run_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
