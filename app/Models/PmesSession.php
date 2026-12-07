<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PmesSession extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'session_date',
        'venue',
        'facilitator',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'session_date' => 'date',
        ];
    }
}
