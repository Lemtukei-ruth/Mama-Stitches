<?php

namespace Database\Seeders;

use App\Enums\StockLocationType;
use App\Models\StockLocation;
use Illuminate\Database\Seeder;

class StockLocationSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [
            [
                'name' => 'Central Store',
                'location_type' => StockLocationType::Central->value,
                'address_or_description' => 'Main store for raw materials and packaging.',
            ],
            [
                'name' => 'Finished Goods Store',
                'location_type' => StockLocationType::FinishedGoods->value,
                'address_or_description' => 'Saleable, quality-accepted finished products.',
            ],
        ];

        foreach ($locations as $location) {
            StockLocation::query()->firstOrCreate(
                ['name' => $location['name']],
                [...$location, 'is_active' => true]
            );
        }
    }
}
