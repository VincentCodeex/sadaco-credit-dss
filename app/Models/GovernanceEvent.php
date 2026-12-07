<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GovernanceEvent extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'event_type',
        'title',
        'event_date',
        'notice_sent_at',
        'eligible_voters_count',
        'attendees_count',
        'quorum_percentage_required',
        'quorum_met',
        'minutes_path',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'notice_sent_at' => 'datetime',
            'eligible_voters_count' => 'integer',
            'attendees_count' => 'integer',
            'quorum_percentage_required' => 'decimal:2',
            'quorum_met' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
