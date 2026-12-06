<?php

namespace App\Models;

use App\Enums\FacilityBookingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FacilityBooking extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'booking_no',
        'facility_id',
        'user_id',
        'booker_type',
        'scheduled_date',
        'time_slot',
        'operating_location',
        'estimated_quantity',
        'rate_applied',
        'computed_fee',
        'status',
        'payment_status',
        'approved_by',
        'approved_at',
        'remarks',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => FacilityBookingStatus::class,
            'scheduled_date' => 'date',
            'estimated_quantity' => 'decimal:2',
            'rate_applied' => 'decimal:2',
            'computed_fee' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FacilityPayment::class);
    }

    public function jobOrder(): HasOne
    {
        return $this->hasOne(OperatorJobOrder::class);
    }
}
