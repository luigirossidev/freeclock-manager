<?php

namespace App\Models;

use Database\Factories\DeviceCodeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Codice che un dispositivo invia alle API OTA per ricevere il proprio file .bin.
 */
class DeviceCode extends Model
{
    /** @use HasFactory<DeviceCodeFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'description',
    ];

    /**
     * @return HasMany<FirmwareFile, $this>
     */
    public function firmwareFiles(): HasMany
    {
        return $this->hasMany(FirmwareFile::class);
    }

    /**
     * Etichetta da mostrare nelle select: "FC01 — FreeClock v1".
     */
    public function getLabel(): string
    {
        return $this->name ? "{$this->code} — {$this->name}" : $this->code;
    }
}
