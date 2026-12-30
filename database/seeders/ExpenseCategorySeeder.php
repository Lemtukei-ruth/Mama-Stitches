<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;

class ExpenseCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Raw Materials & Supplies' => 'Beads, yarn, hooks, linings and craft inputs.',
            'Artisan Training' => 'Trainer fees, venues, training materials and refreshments.',
            'Packaging & Branding' => 'Boxes, labels, bags and branded stationery.',
            'Transport & Logistics' => 'Material delivery, field travel and order couriers.',
            'Marketing & Website' => 'Hosting, domain, photography and campaigns.',
            'Operations & Utilities' => 'General enterprise administration and utilities.',
        ];

        foreach ($categories as $name => $description) {
            ExpenseCategory::query()->firstOrCreate(
                ['name' => $name],
                ['description' => $description, 'is_active' => true]
            );
        }
    }
}
