<?php

namespace App\Mcp\Tools\Firmware;

use App\Mcp\Support\Presenter;
use App\Mcp\Support\RemoteFile;
use App\Mcp\Support\Translations;
use App\Models\Firmware;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use RuntimeException;

#[IsIdempotent]
#[Description('Modifica un firmware: nome, note, device_code, versione o file .bin (riscaricato da un URL https). Si aggiornano solo i campi passati; per le traduzioni una stringa vuota rimuove quella lingua (non quella italiana). Per pubblicare/ritirare usa set-firmware-active.')]
class UpdateFirmware extends Tool
{
    public function handle(Request $request): Response
    {
        $firmware = Firmware::find($request->get('id'));

        if (! $firmware) {
            return Response::error('Firmware '.$request->get('id').' non trovato.');
        }

        $data = $request->validate([
            'id' => ['required', 'integer'],
            ...Translations::rules('name', required: false, max: 255),
            ...Translations::rules('notes', required: false),
            'device_code' => ['sometimes', 'string', 'max:255'],
            'version' => [
                'sometimes', 'integer', 'min:0',
                Rule::unique('firmwares', 'version')
                    ->where('device_code', $request->get('device_code', $firmware->device_code))
                    ->ignore($firmware->id),
            ],
            'bin_url' => ['sometimes', 'url:https'],
        ], [
            'version.unique' => 'Esiste già un firmware con questa versione per questo device_code.',
        ]);

        if (isset($data['bin_url'])) {
            try {
                $firmware->bin_file = RemoteFile::download($data['bin_url'], 'firmware', 'bin');
            } catch (RuntimeException $e) {
                return Response::error('File .bin: '.$e->getMessage());
            }
        }

        if (isset($data['name'])) {
            Translations::apply($firmware, 'name', $data['name']);
        }

        if (isset($data['notes'])) {
            Translations::apply($firmware, 'notes', $data['notes'], Translations::richText(...));
        }

        $firmware->fill(collect($data)->only(['device_code', 'version'])->all());
        $firmware->save();

        return Response::json(Presenter::firmware($firmware->fresh(), withNotes: true));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('ID del firmware.')->required(),
            'name' => Translations::schema($schema, 'Nuovo nome, solo per le lingue da cambiare.'),
            'notes' => Translations::schema($schema, 'Nuove note di rilascio in Markdown (o HTML), solo per le lingue da cambiare.'),
            'device_code' => $schema->string()->description('Nuovo codice dispositivo.'),
            'version' => $schema->integer()->min(0)->description('Nuovo numero di versione.'),
            'bin_url' => $schema->string()->format('uri')->description('URL https di un nuovo file .bin che sostituisce quello attuale.'),
        ];
    }
}
