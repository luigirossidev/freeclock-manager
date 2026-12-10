<?php

namespace App\Mcp\Tools\Firmware;

use App\Mcp\Support\Presenter;
use App\Mcp\Support\Translations;
use App\Models\FirmwareRelease;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Modifica un rilascio firmware: nome, note o versione. Si aggiornano solo i campi passati; per le traduzioni una stringa vuota rimuove quella lingua (non quella italiana). Per i file .bin usa set-firmware-file, per pubblicare/ritirare set-firmware-active.')]
class UpdateFirmware extends Tool
{
    public function handle(Request $request): Response
    {
        $release = FirmwareRelease::find($request->get('id'));

        if (! $release) {
            return Response::error('Rilascio firmware '.$request->get('id').' non trovato.');
        }

        $data = $request->validate([
            'id' => ['required', 'integer'],
            ...Translations::rules('name', required: false, max: 255),
            ...Translations::rules('notes', required: false),
            'version' => ['sometimes', 'integer', 'min:0', Rule::unique(FirmwareRelease::class, 'version')->ignore($release->id)],
        ], [
            'version.unique' => 'Esiste già un rilascio con questa versione.',
        ]);

        if (isset($data['name'])) {
            Translations::apply($release, 'name', $data['name']);
        }

        if (isset($data['notes'])) {
            Translations::apply($release, 'notes', $data['notes'], Translations::richText(...));
        }

        if (isset($data['version'])) {
            $release->version = $data['version'];
        }

        $release->save();

        return Response::json(Presenter::firmware($release->fresh(), withNotes: true));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('ID del rilascio firmware.')->required(),
            'name' => Translations::schema($schema, 'Nuovo nome, solo per le lingue da cambiare.'),
            'notes' => Translations::schema($schema, 'Nuove note di rilascio in Markdown (o HTML), solo per le lingue da cambiare.'),
            'version' => $schema->integer()->min(0)->description('Nuovo numero di versione.'),
        ];
    }
}
