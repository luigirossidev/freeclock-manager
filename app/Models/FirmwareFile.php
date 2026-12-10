<?php

namespace App\Models;

use Database\Factories\FirmwareFileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * File .bin di un rilascio per uno specifico device code.
 */
class FirmwareFile extends Model
{
    /** @use HasFactory<FirmwareFileFactory> */
    use HasFactory;

    protected $fillable = [
        'firmware_release_id',
        'device_code_id',
        'bin_file',
    ];

    /**
     * @return BelongsTo<FirmwareRelease, $this>
     */
    public function release(): BelongsTo
    {
        return $this->belongsTo(FirmwareRelease::class, 'firmware_release_id');
    }

    /**
     * @return BelongsTo<DeviceCode, $this>
     */
    public function deviceCode(): BelongsTo
    {
        return $this->belongsTo(DeviceCode::class);
    }

    /**
     * File che un dispositivo deve ricevere via OTA: quello del rilascio pubblicato con la versione più alta
     * tra quelli che hanno un file per il suo device code.
     */
    public static function latestPublishedFor(string $deviceCode): ?self
    {
        return static::query()
            ->select('firmware_files.*')
            ->join('firmware_releases', 'firmware_releases.id', '=', 'firmware_files.firmware_release_id')
            ->join('device_codes', 'device_codes.id', '=', 'firmware_files.device_code_id')
            ->where('device_codes.code', $deviceCode)
            ->where('firmware_releases.is_active', true)
            ->orderByDesc('firmware_releases.version')
            ->with(['release', 'deviceCode'])
            ->first();
    }
}
