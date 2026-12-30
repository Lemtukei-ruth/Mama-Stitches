<?php

namespace Database\Factories;

use App\Models\TrainingProgramme;
use App\Models\TrainingSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingSession>
 */
class TrainingSessionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'programme_id' => TrainingProgramme::factory(),
            'title' => 'Session: '.fake()->words(3, true),
            'session_date' => now()->toDateString(),
            'location' => fake()->city(),
            'trainer_name' => fake()->name(),
            'objectives' => fake()->sentence(),
        ];
    }
}
