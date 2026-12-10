<?php

namespace Tests\Feature;

use App\Models\DeviceCode;
use App\Models\FirmwareFile;
use App\Models\FirmwareRelease;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FirmwareOtaApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_device_receives_highest_published_release_with_a_file_for_its_code(): void
    {
        $fc01 = DeviceCode::factory()->create(['code' => 'FC01']);
        $fc02 = DeviceCode::factory()->create(['code' => 'FC02']);

        $this->releaseWithFiles(1, published: true, deviceCodes: [$fc01, $fc02]);
        $this->releaseWithFiles(2, published: true, deviceCodes: [$fc01]);
        $this->releaseWithFiles(3, published: false, deviceCodes: [$fc01, $fc02]);

        $this->get('/api/fw/ver?device=FC01')->assertOk()->assertContent('2');
        $this->get('/api/fw/ver?device=FC02')->assertOk()->assertContent('1');
        $this->get('/api/fw/ver?device=FC99')->assertContent('No firmware found');
        $this->get('/api/fw/ver')->assertContent('Invalid Request');
    }

    public function test_download_returns_the_bin_of_the_device_code(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('firmware/fc01.bin', 'FC01-BIN');
        Storage::disk('public')->put('firmware/fc02.bin', 'FC02-BIN');

        $release = FirmwareRelease::factory()->published()->create(['version' => 7]);
        FirmwareFile::factory()->for($release, 'release')->for(DeviceCode::factory()->state(['code' => 'FC01']))->create(['bin_file' => 'firmware/fc01.bin']);
        FirmwareFile::factory()->for($release, 'release')->for(DeviceCode::factory()->state(['code' => 'FC02']))->create(['bin_file' => 'firmware/fc02.bin']);

        $response = $this->get('/api/fw/dl?device=FC02');

        $response->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="FC02_7.bin"');
        $this->assertSame('FC02-BIN', $response->getContent());
    }

    /**
     * @param  array<int, DeviceCode>  $deviceCodes
     */
    private function releaseWithFiles(int $version, bool $published, array $deviceCodes): FirmwareRelease
    {
        $release = FirmwareRelease::factory()->create(['version' => $version, 'is_active' => $published]);

        foreach ($deviceCodes as $deviceCode) {
            FirmwareFile::factory()->for($release, 'release')->for($deviceCode)->create();
        }

        return $release;
    }
}
