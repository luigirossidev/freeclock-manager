<?php

namespace App\Mcp\Tools\Firmware;

use App\Mcp\Support\Presenter;
use App\Models\FirmwareFile;
use App\Models\FirmwareRelease;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Pubblica (active=true) o riporta in bozza (active=false) un rilascio firmware per gli aggiornamenti OTA. Per pubblicare serve almeno un file .bin. Attenzione: per ogni device code i dispositivi scaricano il rilascio pubblicato con la versione più alta. Usala solo quando l\'utente lo chiede esplicitamente.')]
class SetFirmwareActive extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'id' => ['required', 'integer'],
            'active' => ['required', 'boolean'],
        ]);

        $release = FirmwareRelease::find($data['id']);

        if (! $release) {
            return Response::error("Rilascio firmware {$data['id']} non trovato.");
        }

        if ($data['active'] && ! $release->canBePublished()) {
            return Response::error('Il rilascio non ha file .bin: aggiungine almeno uno con set-firmware-file prima di pubblicarlo.');
        }

        $release->is_active = $data['active'];
        $release->save();

        $release->load('files.deviceCode');

        return Response::json([
            ...Presenter::firmware($release),
            'ota_version_now_served' => $release->files
                ->mapWithKeys(fn (FirmwareFile $file): array => [
                    $file->deviceCode->code => FirmwareFile::latestPublishedFor($file->deviceCode->code)?->release->version,
                ])
                ->sortKeys()
                ->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('ID del rilascio firmware.')->required(),
            'active' => $schema->boolean()->description('true = pubblicato per OTA, false = bozza.')->required(),
        ];
    }
}
