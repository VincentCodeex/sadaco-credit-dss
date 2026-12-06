<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DemandLetter extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'loan_id',
        'letter_level',
        'reference_no',
        'overdue_amount',
        'generated_by',
        'generated_at',
        'pdf_path',
        'remarks',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'overdue_amount' => 'decimal:2',
            'generated_at' => 'datetime',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
