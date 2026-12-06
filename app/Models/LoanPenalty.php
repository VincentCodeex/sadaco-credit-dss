<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanPenalty extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'loan_id',
        'schedule_id',
        'days_overdue',
        'penalty_amount',
        'status',
        'applied_by',
        'applied_at',
        'remarks',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'penalty_amount' => 'decimal:2',
            'applied_at' => 'datetime',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(LoanRepaymentSchedule::class, 'schedule_id');
    }

    public function applier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applied_by');
    }
}
