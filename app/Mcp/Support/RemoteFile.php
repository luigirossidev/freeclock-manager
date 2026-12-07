<?php

namespace App\Mcp\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Scarica un file da un URL https e lo salva sul disco "public"
 * (lo stesso usato dal pannello Filament, dalle API e dall'observer delle news).
 */
class RemoteFile
{
    public const MAX_BYTES = 32 * 1024 * 1024;

    /**
     * @param  list<string>|null  $allowedMimePrefixes  es. ['image/'] per accettare solo immagini
     * @return string Percorso relativo sul disco public
     *
     * @throws RuntimeException
     */
    public static function download(string $url, string $directory, string $extension, ?array $allowedMimePrefixes = null): string
    {
        if (! str_starts_with(strtolower($url), 'https://')) {
            throw new RuntimeException('Sono accettati solo URL https.');
        }

        $response = Http::timeout(120)->withOptions(['allow_redirects' => ['max' => 5, 'protocols' => ['https']]])->get($url);

        if (! $response->successful()) {
            throw new RuntimeException("Download non riuscito (HTTP {$response->status()}).");
        }

        $body = $response->body();

        if ($body === '') {
            throw new RuntimeException('Il file scaricato è vuoto.');
        }

        if (strlen($body) > self::MAX_BYTES) {
            throw new RuntimeException('Il file supera la dimensione massima di '.(self::MAX_BYTES / 1024 / 1024).' MB.');
        }

        if ($allowedMimePrefixes !== null) {
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($body) ?: '';

            if (! collect($allowedMimePrefixes)->contains(fn (string $prefix) => str_starts_with($mime, $prefix))) {
                throw new RuntimeException("Tipo di file non valido ({$mime}).");
            }

            if (str_starts_with($mime, 'image/')) {
                $extension = match ($mime) {
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                    'image/gif' => 'gif',
                    default => $extension,
                };
            }
        }

        $path = trim($directory, '/').'/'.Str::ulid().'.'.$extension;

        Storage::disk('public')->put($path, $body);

        return $path;
    }
}
