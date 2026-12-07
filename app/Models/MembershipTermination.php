<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipTermination extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'termination_type',
        'status',
        'notice_date',
        'effective_date',
        'hearing_date',
        'cause',
        'written_decision_summary',
        'board_resolution_id',
        'appeal_deadline',
        'appealed_at',
        'next_of_kin_name',
        'gross_share_and_interests',
        'offset_loan_balance',
        'refundable_amount',
        'solvency_check_passed',
        'refund_or_no',
        'refunded_at',
        'recorded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'notice_date' => 'date',
            'effective_date' => 'date',
            'hearing_date' => 'date',
            'appeal_deadline' => 'date',
            'appealed_at' => 'datetime',
            'gross_share_and_interests' => 'decimal:2',
            'offset_loan_balance' => 'decimal:2',
            'refundable_amount' => 'decimal:2',
            'solvency_check_passed' => 'boolean',
            'refunded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function boardResolution(): BelongsTo
    {
        return $this->belongsTo(BoardResolution::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
