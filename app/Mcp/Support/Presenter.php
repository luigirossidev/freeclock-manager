<?php

namespace App\Mcp\Support;

use App\Models\DeviceCode;
use App\Models\FirmwareFile;
use App\Models\FirmwareRelease;
use App\Models\News;
use Illuminate\Support\Facades\Storage;

/**
 * Rappresentazione JSON di news e firmware restituita dagli strumenti MCP.
 */
class Presenter
{
    /**
     * @return array<string, mixed>
     */
    public static function news(News $news, bool $withContent = false): array
    {
        $data = [
            'id' => $news->id,
            'status' => self::newsStatus($news),
            'published_at' => $news->published_at?->toIso8601String(),
            'title' => $news->getTranslations('title'),
            'image_url' => $news->image ? Storage::disk('public')->url($news->image) : null,
            'admin_url' => url("/admin/news/{$news->id}/edit"),
            'updated_at' => $news->updated_at?->toIso8601String(),
        ];

        if ($withContent) {
            $data['content_html'] = $news->getTranslations('content');
        }

        return $data;
    }

    public static function newsStatus(News $news): string
    {
        return match (true) {
            $news->published_at === null => 'draft',
            $news->published_at->isFuture() => 'scheduled',
            default => 'published',
        };
    }

    /**
     * @return array<string, mixed>
     */
    public static function firmware(FirmwareRelease $release, bool $withNotes = false): array
    {
        $disk = Storage::disk('public');
        $release->loadMissing('files.deviceCode');

        $data = [
            'id' => $release->id,
            'version' => (int) $release->version,
            'is_active' => (bool) $release->is_active,
            'name' => $release->getTranslations('name'),
            'files' => $release->files
                ->sortBy(fn (FirmwareFile $file): string => $file->deviceCode->code)
                ->map(fn (FirmwareFile $file): array => [
                    'device_code' => $file->deviceCode->code,
                    'bin_file' => $file->bin_file,
                    'bin_size_bytes' => $disk->exists($file->bin_file) ? $disk->size($file->bin_file) : null,
                ])
                ->values()
                ->all(),
            'admin_url' => url("/admin/firmware/{$release->id}/edit"),
            'updated_at' => $release->updated_at?->toIso8601String(),
        ];

        if ($withNotes) {
            $data['notes_html'] = $release->getTranslations('notes');
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public static function deviceCode(DeviceCode $deviceCode): array
    {
        return [
            'code' => $deviceCode->code,
            'name' => $deviceCode->name,
            'description' => $deviceCode->description,
        ];
    }
}
