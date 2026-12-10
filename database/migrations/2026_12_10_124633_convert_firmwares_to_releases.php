<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Da "un record per device code" a "un rilascio per versione con un file .bin per ogni device code".
 *
 * I vecchi firmware vengono raggruppati per numero di versione: nome e note sono presi dal primo record
 * (id più basso), il rilascio è pubblicato se almeno uno dei record lo era. I file .bin non vengono spostati.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('firmware_releases', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->unsignedInteger('version')->unique();
            $table->json('notes')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        Schema::create('firmware_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('firmware_release_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_code_id')->constrained()->restrictOnDelete();
            $table->string('bin_file');
            $table->timestamps();

            $table->unique(['firmware_release_id', 'device_code_id']);
        });

        $this->migrateLegacyFirmwares();

        Schema::dropIfExists('firmwares');
    }

    public function down(): void
    {
        Schema::create('firmwares', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->string('device_code');
            $table->integer('version');
            $table->string('bin_file');
            $table->boolean('is_active')->default(false);
            $table->json('notes')->nullable();
            $table->timestamps();
        });

        $files = DB::table('firmware_files')
            ->join('firmware_releases', 'firmware_releases.id', '=', 'firmware_files.firmware_release_id')
            ->join('device_codes', 'device_codes.id', '=', 'firmware_files.device_code_id')
            ->orderBy('firmware_files.id')
            ->get([
                'firmware_releases.name',
                'firmware_releases.notes',
                'firmware_releases.version',
                'firmware_releases.is_active',
                'device_codes.code as device_code',
                'firmware_files.bin_file',
                'firmware_files.created_at',
                'firmware_files.updated_at',
            ]);

        foreach ($files as $file) {
            DB::table('firmwares')->insert((array) $file);
        }

        Schema::dropIfExists('firmware_files');
        Schema::dropIfExists('firmware_releases');
        Schema::dropIfExists('device_codes');
    }

    private function migrateLegacyFirmwares(): void
    {
        if (! Schema::hasTable('firmwares')) {
            return;
        }

        $deviceCodeIds = [];

        DB::table('firmwares')->orderBy('id')->get()
            ->groupBy(fn (object $row): int => (int) $row->version)
            ->sortKeys()
            ->each(function (Collection $rows, int $version) use (&$deviceCodeIds): void {
                $first = $rows->first();
                $isActive = $rows->contains(fn (object $row): bool => (bool) $row->is_active);

                if ($isActive && $rows->contains(fn (object $row): bool => ! $row->is_active)) {
                    Log::warning("Migrazione firmware: la versione {$version} aveva record pubblicati e non pubblicati, il rilascio è stato pubblicato per tutti i device code.");
                }

                $releaseId = DB::table('firmware_releases')->insertGetId([
                    'name' => $first->name,
                    'version' => $version,
                    'notes' => $first->notes,
                    'is_active' => $isActive,
                    'created_at' => $rows->min('created_at'),
                    'updated_at' => $rows->max('updated_at'),
                ]);

                $rows->groupBy(fn (object $row): string => trim($row->device_code))
                    ->each(function (Collection $rowsForCode, string $code) use ($releaseId, $version, &$deviceCodeIds): void {
                        if ($rowsForCode->count() > 1) {
                            Log::warning("Migrazione firmware: più record per la versione {$version} e il device code {$code}, tenuto il più recente (pubblicato se presente).");
                        }

                        $row = $rowsForCode->sortByDesc(fn (object $row): array => [(int) $row->is_active, $row->id])->first();

                        $deviceCodeIds[$code] ??= DB::table('device_codes')->insertGetId([
                            'code' => $code,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        DB::table('firmware_files')->insert([
                            'firmware_release_id' => $releaseId,
                            'device_code_id' => $deviceCodeIds[$code],
                            'bin_file' => $row->bin_file,
                            'created_at' => $row->created_at,
                            'updated_at' => $row->updated_at,
                        ]);
                    });
            });
    }
};
