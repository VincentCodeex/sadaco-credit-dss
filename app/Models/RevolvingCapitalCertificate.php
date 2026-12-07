<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevolvingCapitalCertificate extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'serial_no',
        'user_id',
        'source_type',
        'amount',
        'interest_rate',
        'issued_date',
        'retirement_date',
        'status',
        'board_resolution_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'interest_rate' => 'decimal:4',
            'issued_date' => 'date',
            'retirement_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
