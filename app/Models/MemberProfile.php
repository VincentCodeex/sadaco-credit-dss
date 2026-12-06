<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberProfile extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'member_code',
        'birth_date',
        'gender',
        'civil_status',
        'address',
        'barangay',
        'occupation',
        'land_tenure',
        'farm_size_ha',
        'monthly_income',
        'other_income',
        'household_size',
        'share_capital_balance',
        'cbu_balance',
        'savings_balance',
        'current_loan_cycle',
        'current_loan_limit',
        'joined_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'farm_size_ha' => 'decimal:2',
            'monthly_income' => 'decimal:2',
            'other_income' => 'decimal:2',
            'share_capital_balance' => 'decimal:2',
            'cbu_balance' => 'decimal:2',
            'savings_balance' => 'decimal:2',
            'current_loan_limit' => 'decimal:2',
            'joined_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
