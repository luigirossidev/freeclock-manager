<?php

namespace Database\Factories;

use App\Models\DeviceCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeviceCode>
 */
class DeviceCodeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('FC##??')),
            'name' => fake()->words(2, true),
            'description' => null,
        ];
    }
}
