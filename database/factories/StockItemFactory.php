<?php

namespace Database\Factories;

use App\Enums\StockItemType;
use App\Models\StockItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockItem>
 */
class StockItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'MAT-'.fake()->unique()->numerify('#####'),
            'name' => ucfirst(fake()->words(2, true)),
            'description' => null,
            'item_type' => StockItemType::Material,
            'unit' => 'pcs',
            'minimum_level' => 0,
            'standard_cost' => 50,
            'currency' => 'KES',
            'is_active' => true,
        ];
    }
}
