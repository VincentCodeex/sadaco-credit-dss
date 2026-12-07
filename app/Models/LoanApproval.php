<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanApproval extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'loan_application_id',
        'step_order',
        'role_flag',
        'approver_id',
        'decision',
        'recommended_amount',
        'remarks',
        'override_justification',
        'decided_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'step_order' => 'integer',
            'recommended_amount' => 'decimal:2',
            'decided_at' => 'datetime',
        ];
    }

    public function loanApplication(): BelongsTo
    {
        return $this->belongsTo(LoanApplication::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
