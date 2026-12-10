<?php

namespace Database\Factories;

use App\Models\DeviceCode;
use App\Models\FirmwareFile;
use App\Models\FirmwareRelease;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FirmwareFile>
 */
class FirmwareFileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'firmware_release_id' => FirmwareRelease::factory(),
            'device_code_id' => DeviceCode::factory(),
            'bin_file' => 'firmware/'.fake()->uuid().'.bin',
        ];
    }
}
