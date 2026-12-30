<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class InitialUsersSeeder extends Seeder
{
    public function run(): void
    {
        $founderRole = Role::query()->where('slug', Role::FOUNDER)->firstOrFail();
        $opsRole = Role::query()->where('slug', Role::OPERATIONS_MANAGER)->firstOrFail();

        $founder = User::query()->firstOrCreate(
            ['email' => env('MSEMS_FOUNDER_EMAIL', 'founder@mamastitches.com')],
            [
                'name' => env('MSEMS_FOUNDER_NAME', 'Mama Stitches Founder'),
                'password' => Hash::make(env('MSEMS_FOUNDER_PASSWORD', 'ChangeMe!2026')),
                'is_active' => true,
            ]
        );
        $founder->roles()->syncWithoutDetaching([$founderRole->id]);

        $opsManager = User::query()->firstOrCreate(
            ['email' => env('MSEMS_OPS_EMAIL', 'operations@mamastitches.com')],
            [
                'name' => env('MSEMS_OPS_NAME', 'Operations Manager'),
                'password' => Hash::make(env('MSEMS_OPS_PASSWORD', 'ChangeMe!2026')),
                'is_active' => true,
            ]
        );
        $opsManager->roles()->syncWithoutDetaching([$opsRole->id]);
    }
}
