<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Restructuring extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'loan_id',
        'restructuring_no',
        'previous_balance',
        'accrued_interest',
        'accrued_penalty',
        'new_principal',
        'new_term_months',
        'new_interest_rate',
        'reason',
        'approved_by',
        'approved_at',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'restructuring_no' => 'integer',
            'previous_balance' => 'decimal:2',
            'accrued_interest' => 'decimal:2',
            'accrued_penalty' => 'decimal:2',
            'new_principal' => 'decimal:2',
            'new_term_months' => 'integer',
            'new_interest_rate' => 'decimal:4',
            'approved_at' => 'datetime',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(LoanRepaymentSchedule::class);
    }
}
