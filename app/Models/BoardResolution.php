<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoardResolution extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'resolution_no',
        'series_year',
        'meeting_date',
        'resolution_type',
        'subject',
        'summary',
        'status',
        'attested_by',
        'approved_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'series_year' => 'integer',
            'meeting_date' => 'date',
        ];
    }

    public function attester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
