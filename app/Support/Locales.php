<?php

namespace App\Support;

/**
 * Lingue supportate dal progetto (config/freeclock.php → locales).
 * La prima lingua della lista è quella di default (italiano).
 */
class Locales
{
    /** @return list<string> */
    public static function all(): array
    {
        return array_keys(config('freeclock.locales'));
    }

    public static function default(): string
    {
        return array_key_first(config('freeclock.locales'));
    }

    /**
     * Normalizza la lingua richiesta ("ES", "es-ES", "es_es" → "es") e, se non è supportata
     * oppure $hasContent dice che non ci sono contenuti in quella lingua, ripiega sulla lingua di default.
     *
     * @param  (callable(string): bool)|null  $hasContent
     */
    public static function resolve(?string $lang, ?callable $hasContent = null): string
    {
        $lang = strtolower(preg_split('/[-_]/', trim((string) $lang))[0]);

        if (! in_array($lang, self::all(), true)) {
            return self::default();
        }

        if ($hasContent !== null && $lang !== self::default() && ! $hasContent($lang)) {
            return self::default();
        }

        return $lang;
    }
}
