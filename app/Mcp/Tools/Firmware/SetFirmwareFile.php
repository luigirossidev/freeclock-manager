<?php

namespace App\Mcp\Tools\Firmware;

use App\Mcp\Support\DeviceCodes;
use App\Mcp\Support\Presenter;
use App\Mcp\Support\RemoteFile;
use App\Models\DeviceCode;
use App\Models\FirmwareRelease;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Storage;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use RuntimeException;

#[IsIdempotent]
#[Description('Aggiunge a un rilascio firmware il file .bin per un device code, scaricandolo da un URL https (es. asset di una release GitHub). Se il rilascio ha già un file per quel device code, lo sostituisce. Attenzione: se il rilascio è già pubblicato, i dispositivi ricevono subito il nuovo file.')]
class SetFirmwareFile extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'id' => ['required', 'integer'],
            'device_code' => ['required', 'string', DeviceCodes::existsRule()],
            'bin_url' => ['required', 'url:https'],
        ], [
            'device_code.exists' => DeviceCodes::notFoundMessage(),
        ]);

        $release = FirmwareRelease::find($data['id']);

        if (! $release) {
            return Response::error("Rilascio firmware {$data['id']} non trovato.");
        }

        try {
            $binFile = RemoteFile::download($data['bin_url'], 'firmware', 'bin');
        } catch (RuntimeException $e) {
            return Response::error('File .bin: '.$e->getMessage());
        }

        $file = $release->files()->firstOrNew([
            'device_code_id' => DeviceCode::where('code', $data['device_code'])->value('id'),
        ]);
        $previousBinFile = $file->bin_file;
        $file->bin_file = $binFile;
        $file->save();

        if ($previousBinFile) {
            Storage::disk('public')->delete($previousBinFile);
        }

        return Response::json(Presenter::firmware($release->fresh(), withNotes: true));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('ID del rilascio firmware.')->required(),
            'device_code' => $schema->string()->description('Codice dispositivo registrato (vedi list-device-codes).')->required(),
            'bin_url' => $schema->string()->format('uri')->description('URL https del file .bin da scaricare (max 32 MB).')->required(),
        ];
    }
}
