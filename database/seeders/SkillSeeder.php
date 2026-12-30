<?php

namespace Database\Seeders;

use App\Models\Skill;
use Illuminate\Database\Seeder;

class SkillSeeder extends Seeder
{
    public function run(): void
    {
        $skills = [
            [
                'name' => 'Beadwork',
                'description' => 'Traditional and contemporary beadwork (priority pilot craft track).',
                'is_active' => true,
            ],
            [
                'name' => 'Crochet',
                'description' => 'Handcrafted crochet pieces and patterns (priority pilot craft track).',
                'is_active' => true,
            ],
            [
                'name' => 'Knitting',
                'description' => 'Hand knitting (secondary craft development track).',
                'is_active' => true,
            ],
            [
                'name' => 'Quality Finishing',
                'description' => 'Final inspection, edging, fastening and packaging readiness.',
                'is_active' => true,
            ],
        ];

        foreach ($skills as $skill) {
            Skill::query()->firstOrCreate(
                ['name' => $skill['name']],
                $skill
            );
        }
    }
}
