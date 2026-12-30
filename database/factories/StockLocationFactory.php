<?php

namespace Database\Factories;

use App\Enums\StockLocationType;
use App\Models\StockLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockLocation>
 */
class StockLocationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->city().' Store',
            'location_type' => StockLocationType::Central,
            'is_active' => true,
        ];
    }
}
