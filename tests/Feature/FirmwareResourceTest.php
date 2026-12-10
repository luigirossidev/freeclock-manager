<?php

namespace Tests\Feature;

use App\Filament\Resources\DeviceCodeResource\Pages\ManageDeviceCodes;
use App\Filament\Resources\FirmwareResource\Pages\CreateFirmware;
use App\Filament\Resources\FirmwareResource\Pages\EditFirmware;
use App\Filament\Resources\FirmwareResource\Pages\ListFirmware;
use App\Models\DeviceCode;
use App\Models\FirmwareFile;
use App\Models\FirmwareRelease;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class FirmwareResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['freeclock.admin_email_domain' => '@freeclock.test']);
        $this->actingAs(User::factory()->create(['email' => 'admin@freeclock.test']));

        Storage::fake('public');
    }

    public function test_releases_can_be_filtered_by_device_code(): void
    {
        $fc01 = DeviceCode::factory()->create(['code' => 'FC01']);
        $withFc01 = FirmwareFile::factory()->for($fc01)->create()->release;
        $withoutFc01 = FirmwareFile::factory()->create()->release;

        Livewire::test(ListFirmware::class)
            ->assertCanSeeTableRecords([$withFc01, $withoutFc01])
            ->assertSee('FC01')
            ->filterTable('device_code', $fc01->id)
            ->assertCanSeeTableRecords([$withFc01])
            ->assertCanNotSeeTableRecords([$withoutFc01]);
    }

    public function test_draft_release_can_be_saved_without_files(): void
    {
        Livewire::test(CreateFirmware::class)
            ->fillForm([
                'name' => ['it' => 'FreeClock v5', 'en' => 'FreeClock v5', 'es' => 'FreeClock v5'],
                'version' => 5,
                'is_active' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $release = FirmwareRelease::sole();
        $this->assertFalse($release->is_active);
        $this->assertSame(0, $release->files()->count());
    }

    public function test_release_cannot_be_published_without_files(): void
    {
        Livewire::test(CreateFirmware::class)
            ->fillForm([
                'name' => ['it' => 'FreeClock v5', 'en' => 'FreeClock v5', 'es' => 'FreeClock v5'],
                'version' => 5,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['files']);

        $this->assertSame(0, FirmwareRelease::count());
    }

    public function test_release_is_published_with_one_file_per_device_code(): void
    {
        $undoRepeaterFake = Repeater::fake();
        $fc01 = DeviceCode::factory()->create(['code' => 'FC01']);
        $fc02 = DeviceCode::factory()->create(['code' => 'FC02']);

        Livewire::test(CreateFirmware::class)
            ->fillForm([
                'name' => ['it' => 'FreeClock v5', 'en' => 'FreeClock v5', 'es' => 'FreeClock v5'],
                'version' => 5,
                'is_active' => true,
                'files' => [
                    ['device_code_id' => $fc01->id, 'bin_file' => [UploadedFile::fake()->create('fc01.bin', 10)]],
                    ['device_code_id' => $fc02->id, 'bin_file' => [UploadedFile::fake()->create('fc02.bin', 10)]],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $undoRepeaterFake();

        $release = FirmwareRelease::sole();
        $this->assertTrue($release->is_active);
        $this->assertEqualsCanonicalizing([$fc01->id, $fc02->id], $release->files()->pluck('device_code_id')->all());
        $this->get('/api/fw/ver?device=FC02')->assertContent('5');
    }

    public function test_same_device_code_cannot_be_used_twice_in_a_release(): void
    {
        $undoRepeaterFake = Repeater::fake();
        $fc01 = DeviceCode::factory()->create(['code' => 'FC01']);

        Livewire::test(CreateFirmware::class)
            ->fillForm([
                'name' => ['it' => 'FreeClock v5', 'en' => 'FreeClock v5', 'es' => 'FreeClock v5'],
                'version' => 5,
                'files' => [
                    ['device_code_id' => $fc01->id, 'bin_file' => [UploadedFile::fake()->create('a.bin', 10)]],
                    ['device_code_id' => $fc01->id, 'bin_file' => [UploadedFile::fake()->create('b.bin', 10)]],
                ],
            ])
            ->call('create')
            ->assertHasFormErrors();

        $undoRepeaterFake();

        $this->assertSame(0, FirmwareRelease::count());
    }

    public function test_draft_with_files_can_be_published_from_edit_page(): void
    {
        Storage::disk('public')->put('firmware/fc01.bin', 'BIN');
        $release = FirmwareRelease::factory()->create(['version' => 8]);
        FirmwareFile::factory()->for($release, 'release')->for(DeviceCode::factory()->state(['code' => 'FC01']))->create(['bin_file' => 'firmware/fc01.bin']);

        Livewire::test(EditFirmware::class, ['record' => $release->id])
            ->fillForm(['is_active' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($release->fresh()->is_active);
        $this->get('/api/fw/ver?device=FC01')->assertContent('8');
    }

    public function test_device_code_in_use_cannot_be_deleted(): void
    {
        $used = DeviceCode::factory()->create(['code' => 'FC01']);
        FirmwareFile::factory()->for($used)->create();
        $unused = DeviceCode::factory()->create(['code' => 'FC02']);

        Livewire::test(ManageDeviceCodes::class)
            ->assertActionHidden(TestAction::make(DeleteAction::class)->table($used))
            ->callAction(TestAction::make(DeleteAction::class)->table($unused));

        $this->assertModelExists($used);
        $this->assertModelMissing($unused);
    }

    public function test_device_code_must_be_unique(): void
    {
        DeviceCode::factory()->create(['code' => 'FC01']);

        Livewire::test(ManageDeviceCodes::class)
            ->callAction('create', ['code' => 'FC01'])
            ->assertHasFormErrors(['code' => 'unique']);
    }
}
