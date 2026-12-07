<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShareSubscription extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'subscription_no',
        'share_class',
        'shares_subscribed',
        'par_value',
        'total_subscribed_amount',
        'paid_amount',
        'payment_mode',
        'pledge_year',
        'is_initial_subscription',
        'buildup_due_date',
        'board_resolution_ref',
        'status',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'shares_subscribed' => 'integer',
            'par_value' => 'decimal:2',
            'total_subscribed_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'pledge_year' => 'integer',
            'is_initial_subscription' => 'boolean',
            'buildup_due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SharePayment::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(ShareCertificate::class);
    }

    public function paidPercentage(): float
    {
        $total = (float) $this->total_subscribed_amount;
        if ($total <= 0) {
            return 0.0;
        }

        return round(((float) $this->paid_amount / $total) * 100, 2);
    }
}
