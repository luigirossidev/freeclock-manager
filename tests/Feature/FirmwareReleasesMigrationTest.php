<?php

namespace Tests\Feature;

use App\Models\DeviceCode;
use App\Models\FirmwareRelease;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FirmwareReleasesMigrationTest extends TestCase
{
    use RefreshDatabase;

    private Migration $migration;

    protected function setUp(): void
    {
        parent::setUp();

        $this->migration = require database_path('migrations/2026_12_10_124633_convert_firmwares_to_releases.php');

        // torna al vecchio schema "un record per device code"
        $this->migration->down();
    }

    public function test_legacy_firmwares_are_grouped_by_version(): void
    {
        $this->insertLegacy('FC01', 1, active: true, name: 'v1 FC01', bin: 'a.bin');
        $this->insertLegacy('FC02', 1, active: true, name: 'v1 FC02', bin: 'b.bin');
        $this->insertLegacy('FC01', 2, active: false, name: 'v2', bin: 'c.bin');

        $this->migration->up();

        $this->assertFalse(Schema::hasTable('firmwares'));
        $this->assertSame(['FC01', 'FC02'], DeviceCode::query()->orderBy('code')->pluck('code')->all());

        $v1 = FirmwareRelease::where('version', 1)->sole();
        $this->assertTrue($v1->is_active);
        $this->assertSame('v1 FC01', $v1->getTranslation('name', 'it'));
        $this->assertSame('<p>Note v1 FC01</p>', $v1->getTranslation('notes', 'it'));
        $this->assertSame(
            ['FC01' => 'a.bin', 'FC02' => 'b.bin'],
            $v1->files()->with('deviceCode')->get()->mapWithKeys(fn ($file) => [$file->deviceCode->code => $file->bin_file])->sortKeys()->all(),
        );

        $v2 = FirmwareRelease::where('version', 2)->sole();
        $this->assertFalse($v2->is_active);
        $this->assertSame(1, $v2->files()->count());

        $this->get('/api/fw/ver?device=FC01')->assertContent('1');
        $this->get('/api/fw/ver?device=FC02')->assertContent('1');
    }

    public function test_mixed_publication_state_publishes_the_release(): void
    {
        $this->insertLegacy('FC01', 3, active: true, name: 'v3', bin: 'a.bin');
        $this->insertLegacy('FC02', 3, active: false, name: 'v3', bin: 'b.bin');

        $this->migration->up();

        $this->assertTrue(FirmwareRelease::where('version', 3)->sole()->is_active);
    }

    public function test_duplicate_version_and_device_code_keeps_the_published_one(): void
    {
        $this->insertLegacy('FC01', 4, active: true, name: 'v4', bin: 'published.bin');
        $this->insertLegacy('FC01', 4, active: false, name: 'v4 bis', bin: 'draft.bin');

        $this->migration->up();

        $this->assertSame('published.bin', FirmwareRelease::where('version', 4)->sole()->files()->sole()->bin_file);
    }

    public function test_rollback_restores_one_record_per_device_code(): void
    {
        $this->insertLegacy('FC01', 1, active: true, name: 'v1', bin: 'a.bin');
        $this->insertLegacy('FC02', 1, active: true, name: 'v1', bin: 'b.bin');

        $this->migration->up();
        $this->migration->down();

        $rows = DB::table('firmwares')->orderBy('device_code')->get();
        $this->assertCount(2, $rows);
        $this->assertSame(['FC01', 'FC02'], $rows->pluck('device_code')->all());
        $this->assertSame(['a.bin', 'b.bin'], $rows->pluck('bin_file')->all());
        $this->assertSame(['it' => 'v1'], json_decode($rows->first()->name, true));

        $this->migration->up();
    }

    private function insertLegacy(string $deviceCode, int $version, bool $active, string $name, string $bin): void
    {
        DB::table('firmwares')->insert([
            'name' => json_encode(['it' => $name]),
            'device_code' => $deviceCode,
            'version' => $version,
            'bin_file' => $bin,
            'is_active' => $active,
            'notes' => json_encode(['it' => "<p>Note {$name}</p>"]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
