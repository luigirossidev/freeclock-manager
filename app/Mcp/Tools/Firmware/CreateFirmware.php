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
use RuntimeException;

#[Description('Aggiunge un firmware all\'archivio scaricando il file .bin da un URL https (es. asset di una release GitHub). Di default NON è pubblicato: i dispositivi lo ricevono solo dopo set-firmware-active. Le note di rilascio si scrivono in Markdown (o HTML).')]
class CreateFirmware extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            ...Translations::rules('name', required: true, max: 255),
            ...Translations::rules('notes', required: false),
            'device_code' => ['required', 'string', 'max:255'],
            'version' => [
                'required', 'integer', 'min:0',
                Rule::unique('firmwares', 'version')->where('device_code', $request->get('device_code')),
            ],
            'bin_url' => ['required', 'url:https'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'version.unique' => 'Esiste già un firmware con questa versione per questo device_code.',
        ]);

        try {
            $binFile = RemoteFile::download($data['bin_url'], 'firmware', 'bin');
        } catch (RuntimeException $e) {
            return Response::error('File .bin: '.$e->getMessage());
        }

        $firmware = new Firmware;
        $firmware->device_code = $data['device_code'];
        $firmware->version = $data['version'];
        $firmware->bin_file = $binFile;
        $firmware->is_active = $data['is_active'] ?? false;
        Translations::apply($firmware, 'name', $data['name']);
        Translations::apply($firmware, 'notes', $data['notes'] ?? [], Translations::richText(...));
        $firmware->save();

        return Response::json(Presenter::firmware($firmware->fresh(), withNotes: true));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => Translations::schema($schema, 'Nome del firmware per lingua.')->required(),
            'device_code' => $schema->string()->description('Codice del dispositivo a cui è destinato (deve coincidere con quello inviato dal dispositivo alle API OTA).')->required(),
            'version' => $schema->integer()->min(0)->description('Numero di versione intero; i dispositivi aggiornano alla versione attiva più alta.')->required(),
            'bin_url' => $schema->string()->format('uri')->description('URL https del file .bin da scaricare (max 32 MB).')->required(),
            'notes' => Translations::schema($schema, 'Note di rilascio per lingua, in Markdown (o HTML).'),
            'is_active' => $schema->boolean()->description('Pubblica subito per gli aggiornamenti OTA (default false). Usalo solo se l\'utente lo chiede esplicitamente.'),
        ];
    }
}
