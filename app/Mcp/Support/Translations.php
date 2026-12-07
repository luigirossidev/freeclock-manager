<?php

namespace App\Mcp\Support;

use App\Support\Locales;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\ObjectType;
use Illuminate\Support\Str;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;

/**
 * Campi traducibili (spatie/laravel-translatable) esposti via MCP come oggetto { it, en, es }.
 */
class Translations
{
    /**
     * Schema JSON di un campo traducibile: una proprietà stringa per ogni lingua supportata.
     */
    public static function schema(JsonSchema $schema, string $description): ObjectType
    {
        $properties = collect(config('freeclock.locales'))
            ->mapWithKeys(fn (string $label, string $locale) => [
                $locale => $schema->string()->description($label),
            ])
            ->all();

        return $schema->object($properties)
            ->withoutAdditionalProperties()
            ->description($description.' Lingue: '.implode(', ', Locales::all()).'. La lingua di default ('.Locales::default().') è obbligatoria in creazione.');
    }

    /**
     * Regole di validazione per un campo traducibile.
     *
     * @return array<string, array<int, string>>
     */
    public static function rules(string $field, bool $required, ?int $max = null): array
    {
        $rules = [
            $field => [$required ? 'required' : 'sometimes', 'array:'.implode(',', Locales::all())],
            $field.'.*' => array_values(array_filter(['nullable', 'string', $max ? 'max:'.$max : null])),
        ];

        if ($required) {
            $rules[$field.'.'.Locales::default()] = ['required', 'string'];
        }

        return $rules;
    }

    /**
     * Applica al modello le traduzioni ricevute, lasciando invariate le lingue non passate.
     * Una stringa vuota (o null) rimuove la traduzione di quella lingua, tranne quella di default.
     *
     * @param  array<string, string|null>  $incoming
     * @param  (callable(string): string)|null  $transform
     */
    public static function apply(Model $model, string $field, array $incoming, ?callable $transform = null): void
    {
        foreach ($incoming as $locale => $value) {
            $value = is_string($value) ? trim($value) : '';

            if ($value === '') {
                if ($locale !== Locales::default()) {
                    $model->forgetTranslation($field, $locale);
                }

                continue;
            }

            $model->setTranslation($field, $locale, $transform ? $transform($value) : $value);
        }
    }

    /**
     * Testo ricco (news/note firmware): accetta Markdown oppure HTML e restituisce HTML sanificato,
     * nello stesso formato salvato dal RichEditor del pannello.
     */
    public static function richText(string $value): string
    {
        $looksLikeHtml = (bool) preg_match('/<\/?(p|h[1-6]|ul|ol|li|strong|em|b|i|u|a|br|blockquote|pre|code|s)\b/i', $value);

        $html = $looksLikeHtml ? $value : Str::markdown($value, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        return trim(app(HtmlSanitizerInterface::class)->sanitize($html));
    }
}
