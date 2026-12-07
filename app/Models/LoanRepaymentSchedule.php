<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoanRepaymentSchedule extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'loan_id',
        'restructuring_id',
        'installment_no',
        'due_date',
        'principal_due',
        'interest_due',
        'total_due',
        'penalty_due',
        'amount_paid',
        'status',
        'paid_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'principal_due' => 'decimal:2',
            'interest_due' => 'decimal:2',
            'total_due' => 'decimal:2',
            'penalty_due' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function repayments(): HasMany
    {
        return $this->hasMany(LoanRepayment::class, 'schedule_id');
    }

    public function penalties(): HasMany
    {
        return $this->hasMany(LoanPenalty::class, 'schedule_id');
    }
}
