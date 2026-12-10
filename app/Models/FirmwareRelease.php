<?php

namespace App\Models;

use Database\Factories\FirmwareReleaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * Rilascio firmware: nome, note e versione comuni, con un file .bin per ciascun device code.
 * Si può pubblicare solo se ha almeno un file.
 */
class FirmwareRelease extends Model
{
    /** @use HasFactory<FirmwareReleaseFactory> */
    use HasFactory;

    use HasTranslations;

    /** @var array<int, string> */
    public $translatable = ['name', 'notes'];

    protected $fillable = [
        'name',
        'version',
        'is_active',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<FirmwareFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(FirmwareFile::class);
    }

    public function canBePublished(): bool
    {
        return $this->files()->exists();
    }
}
