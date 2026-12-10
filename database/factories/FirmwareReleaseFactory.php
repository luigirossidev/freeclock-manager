<?php

namespace Database\Factories;

use App\Models\FirmwareRelease;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FirmwareRelease>
 */
class FirmwareReleaseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => [
                'it' => 'FreeClock '.fake()->word(),
                'en' => 'FreeClock '.fake()->word(),
                'es' => 'FreeClock '.fake()->word(),
            ],
            'version' => fake()->unique()->numberBetween(1, 100000),
            'notes' => ['it' => '<p>'.fake()->sentence().'</p>'],
            'is_active' => false,
        ];
    }

    /**
     * Rilascio pubblicato per gli aggiornamenti OTA.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => true]);
    }
}
