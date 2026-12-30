<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            ReferenceDataSeeder::class,
            SkillSeeder::class,
            StockLocationSeeder::class,
            CategorySeeder::class,
            ExpenseCategorySeeder::class,
        ]);

        if (app()->environment('local')) {
            $this->call(InitialUsersSeeder::class);
        }
    }
}
