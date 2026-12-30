<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Crochet Bead Bags' => 'Handcrafted pearl and beadwork bags.',
            'Crochet Bikini Sets' => 'Artisan crochet swimwear and beachwear.',
            'Crochet Accessories' => 'Handcrafted earrings, clutches and accessories.',
            'Crochet Decor' => 'Macrame wall hangings and home decor pieces.',
        ];

        foreach ($categories as $name => $description) {
            Category::query()->firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'description' => $description,
                    'is_active' => true,
                ]
            );
        }
    }
}
