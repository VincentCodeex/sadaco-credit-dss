<?php

namespace Database\Seeders;

use App\Models\Facility;
use Illuminate\Database\Seeder;

class FacilitySeeder extends Seeder
{
    public function run(): void
    {
        $facilities = [
            [
                'code' => 'tiller',
                'name' => 'Tiller',
                'category' => 'pre_harvest',
                'unit_type' => 'hectare',
                'output_metric' => 'hectares_tilled',
                'member_rate' => 2500.00,
                'non_member_rate' => 3000.00,
                'daily_capacity' => 1,
                'requires_operator' => true,
                'status' => 'available',
                'description' => 'Pre-harvest land preparation tiller. Configurable default rates.',
            ],
            [
                'code' => 'bao_bao',
                'name' => 'Bao-bao',
                'category' => 'post_harvest',
                'unit_type' => 'trip',
                'output_metric' => 'trips_completed',
                'member_rate' => 300.00,
                'non_member_rate' => 400.00,
                'daily_capacity' => 4,
                'requires_operator' => true,
                'status' => 'available',
                'description' => 'Agricultural transport utility vehicle (Bao-bao). Configurable default rates and unit.',
            ],
            [
                'code' => 'thresher',
                'name' => 'Thresher',
                'category' => 'post_harvest',
                'unit_type' => 'sack',
                'output_metric' => 'sacks_threshed',
                'member_rate' => 50.00,
                'non_member_rate' => 65.00,
                'daily_capacity' => 1,
                'requires_operator' => true,
                'status' => 'available',
                'description' => 'Post-harvest grain thresher. Configurable default rates.',
            ],
            [
                'code' => 'rice_mill',
                'name' => 'Rice Mill',
                'category' => 'post_harvest',
                'unit_type' => 'kilogram',
                'output_metric' => 'kg_rice_milled',
                'member_rate' => 2.50,
                'non_member_rate' => 3.50,
                'daily_capacity' => 4,
                'requires_operator' => true,
                'status' => 'available',
                'description' => 'Post-harvest rice milling facility. Configurable default rates.',
            ],
            [
                'code' => 'sun_drying_floor',
                'name' => 'Traditional Sun-Drying Floor',
                'category' => 'post_harvest',
                'unit_type' => 'sack',
                'output_metric' => 'sacks_sun_dried',
                'member_rate' => 15.00,
                'non_member_rate' => 25.00,
                'daily_capacity' => 5,
                'requires_operator' => false,
                'status' => 'available',
                'description' => 'Post-harvest traditional solar drying pavement. Configurable default rates and operator requirement.',
            ],
        ];

        foreach ($facilities as $facility) {
            Facility::query()->updateOrCreate(
                ['code' => $facility['code']],
                $facility
            );
        }
    }
}
