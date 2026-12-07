<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PersonalDataSheet extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'first_name',
        'middle_name',
        'last_name',
        'civil_status',
        'present_address',
        'barangay',
        'city_municipality',
        'province',
        'birth_place',
        'birth_date',
        'citizenship',
        'has_capacity_to_contract',
        'contact_no',
        'educational_attainment',
        'occupation',
        'rsbsa_no',
        'tin',
        'gov_id_type',
        'gov_id_number',
        'pmes_date',
        'land_area_ha',
        'land_tenure',
        'monthly_salary',
        'annual_salary',
        'other_income_source',
        'monthly_income',
        'nearest_relative_name',
        'nearest_relative_relationship',
        'id_photo_path',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'rsbsa_no',
        'tin',
        'gov_id_number',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'pmes_date' => 'date',
            'has_capacity_to_contract' => 'boolean',
            'land_area_ha' => 'decimal:2',
            'monthly_salary' => 'decimal:2',
            'annual_salary' => 'decimal:2',
            'monthly_income' => 'decimal:2',
            // Data Privacy Act (RA 10173): encrypt sensitive government identifiers at rest
            'rsbsa_no' => 'encrypted',
            'tin' => 'encrypted',
            'gov_id_number' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dependents(): HasMany
    {
        return $this->hasMany(Dependent::class);
    }
}
