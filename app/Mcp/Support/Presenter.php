<?php

namespace App\Mcp\Support;

use App\Models\Firmware;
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
    public static function firmware(Firmware $firmware, bool $withNotes = false): array
    {
        $disk = Storage::disk('public');

        $data = [
            'id' => $firmware->id,
            'device_code' => $firmware->device_code,
            'version' => (int) $firmware->version,
            'is_active' => (bool) $firmware->is_active,
            'name' => $firmware->getTranslations('name'),
            'bin_file' => $firmware->bin_file,
            'bin_size_bytes' => $firmware->bin_file && $disk->exists($firmware->bin_file) ? $disk->size($firmware->bin_file) : null,
            'admin_url' => url("/admin/firmware/{$firmware->id}/edit"),
            'updated_at' => $firmware->updated_at?->toIso8601String(),
        ];

        if ($withNotes) {
            $data['notes_html'] = $firmware->getTranslations('notes');
        }

        return $data;
    }
}
