<?php

namespace Database\Factories;

use App\Enums\ProductionOrderStatus;
use App\Enums\StockItemType;
use App\Models\ProductionOrder;
use App\Models\StockItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductionOrder>
 */
class ProductionOrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_no' => 'PO-'.fake()->unique()->numerify('#####'),
            'finished_stock_item_id' => StockItem::factory()->state(['item_type' => StockItemType::FinishedProduct]),
            'target_quantity' => 10,
            'due_date' => now()->addWeeks(2)->toDateString(),
            'specifications' => 'Standard beadwork specification.',
            'status' => ProductionOrderStatus::Draft,
        ];
    }
}
