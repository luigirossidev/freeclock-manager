<?php

namespace App\Mcp\Tools\Firmware;

use App\Mcp\Support\DeviceCodes;
use App\Mcp\Support\Presenter;
use App\Mcp\Support\RemoteFile;
use App\Mcp\Support\Translations;
use App\Models\DeviceCode;
use App\Models\FirmwareRelease;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use RuntimeException;

#[Description('Crea un rilascio firmware IN BOZZA con nome, versione e note di rilascio (Markdown o HTML), comuni a tutti i dispositivi. I file .bin per device code si possono passare subito in "files" oppure aggiungere dopo con set-firmware-file. Per pubblicare usa set-firmware-active (serve almeno un file).')]
class CreateFirmware extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            ...Translations::rules('name', required: true, max: 255),
            ...Translations::rules('notes', required: false),
            'version' => ['required', 'integer', 'min:0', Rule::unique(FirmwareRelease::class, 'version')],
            'files' => ['sometimes', 'array'],
            'files.*.device_code' => ['required', 'string', 'distinct', DeviceCodes::existsRule()],
            'files.*.bin_url' => ['required', 'url:https'],
        ], [
            'version.unique' => 'Esiste già un rilascio con questa versione: usa update-firmware o set-firmware-file.',
            'files.*.device_code.exists' => DeviceCodes::notFoundMessage(),
            'files.*.device_code.distinct' => 'Ogni device code può avere un solo file per rilascio.',
        ]);

        $downloaded = [];

        try {
            foreach ($data['files'] ?? [] as $file) {
                $downloaded[$file['device_code']] = RemoteFile::download($file['bin_url'], 'firmware', 'bin');
            }
        } catch (RuntimeException $e) {
            Storage::disk('public')->delete(array_values($downloaded));

            return Response::error('File .bin: '.$e->getMessage());
        }

        $release = DB::transaction(function () use ($data, $downloaded): FirmwareRelease {
            $release = new FirmwareRelease;
            $release->version = $data['version'];
            $release->is_active = false;
            Translations::apply($release, 'name', $data['name']);
            Translations::apply($release, 'notes', $data['notes'] ?? [], Translations::richText(...));
            $release->save();

            foreach ($downloaded as $code => $binFile) {
                $release->files()->create([
                    'device_code_id' => DeviceCode::where('code', $code)->value('id'),
                    'bin_file' => $binFile,
                ]);
            }

            return $release;
        });

        return Response::json(Presenter::firmware($release->fresh(), withNotes: true));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => Translations::schema($schema, 'Nome del rilascio per lingua.')->required(),
            'version' => $schema->integer()->min(0)->description('Numero di versione intero, unico tra i rilasci; i dispositivi aggiornano alla versione pubblicata più alta.')->required(),
            'notes' => Translations::schema($schema, 'Note di rilascio per lingua, in Markdown (o HTML).'),
            'files' => $schema->array()->items(
                $schema->object([
                    'device_code' => $schema->string()->description('Codice dispositivo registrato (vedi list-device-codes).')->required(),
                    'bin_url' => $schema->string()->format('uri')->description('URL https del file .bin (max 32 MB).')->required(),
                ])->withoutAdditionalProperties()
            )->description('Facoltativo: un file .bin per ciascun device code.'),
        ];
    }
}
