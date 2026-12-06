<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AnnualSharePledge extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'pledge_year',
        'pledged_amount',
        'paid_amount',
        'status',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pledged_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shareCertificate(): HasOne
    {
        return $this->hasOne(ShareCertificate::class);
    }
}
