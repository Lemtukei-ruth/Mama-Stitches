<?php

namespace Database\Factories;

use App\Enums\ArtisanStage;
use App\Enums\ArtisanStatus;
use App\Models\Artisan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Artisan>
 */
class ArtisanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'artisan_no' => 'MS-'.fake()->unique()->numerify('####'),
            'first_name' => fake()->firstNameFemale(),
            'last_name' => fake()->lastName(),
            'phone' => '+2547'.fake()->numerify('########'),
            'email' => fake()->optional()->safeEmail(),
            'community' => fake()->randomElement(['Pokot', 'Turkana', 'Samburu', 'Maasai']),
            'location' => fake()->city(),
            'private_notes' => null,
            'stage' => ArtisanStage::Learner,
            'status' => ArtisanStatus::Active,
            'public_display_name' => null,
            'public_bio' => null,
            'public_photo_path' => null,
            'public_consent_at' => null,
            'public_published_at' => null,
        ];
    }

    public function consented(): static
    {
        return $this->state(fn (array $attributes) => [
            'public_display_name' => $attributes['first_name'] ?? 'Artisan',
            'public_bio' => 'Handcrafted beadwork and crochet artisan.',
            'public_consent_at' => now(),
        ]);
    }

    public function published(): static
    {
        return $this->consented()->state(fn () => [
            'public_published_at' => now(),
        ]);
    }
}
