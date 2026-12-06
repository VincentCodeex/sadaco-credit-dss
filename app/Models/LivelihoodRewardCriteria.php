<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LivelihoodRewardCriteria extends Model
{
    protected $table = 'livelihood_reward_criteria';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'criteria_json',
        'is_active',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'criteria_json' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function runs(): HasMany
    {
        return $this->hasMany(LivelihoodRewardRun::class, 'criteria_id');
    }
}
