<?php

namespace Database\Factories;

use App\Enums\TrainingProgrammeStatus;
use App\Models\TrainingProgramme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingProgramme>
 */
class TrainingProgrammeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'skill_focus' => 'Beadwork & Crochet',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addWeeks(4)->toDateString(),
            'status' => TrainingProgrammeStatus::Active,
        ];
    }
}
