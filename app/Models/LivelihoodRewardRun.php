<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LivelihoodRewardRun extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'period_label',
        'criteria_id',
        'criteria_snapshot_json',
        'total_evaluated',
        'total_qualified',
        'run_by',
        'run_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'criteria_snapshot_json' => 'array',
            'run_at' => 'datetime',
        ];
    }

    public function criteria(): BelongsTo
    {
        return $this->belongsTo(LivelihoodRewardCriteria::class, 'criteria_id');
    }

    public function runner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'run_by');
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(LivelihoodRewardCandidate::class);
    }
}
