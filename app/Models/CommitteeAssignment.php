<?php

namespace App\Models;

use App\Enums\GovernanceRoleFlag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommitteeAssignment extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'role_flag',
        'term_start',
        'term_end',
        'is_active',
        'appointed_by',
        'board_resolution_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role_flag' => GovernanceRoleFlag::class,
            'term_start' => 'date',
            'term_end' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function appointer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'appointed_by');
    }

    public function boardResolution(): BelongsTo
    {
        return $this->belongsTo(BoardResolution::class);
    }

    public function isCurrentlyActive(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $today = now()->startOfDay();

        if ($this->term_start && $this->term_start->gt($today)) {
            return false;
        }

        if ($this->term_end && $this->term_end->lt($today)) {
            return false;
        }

        return true;
    }
}
