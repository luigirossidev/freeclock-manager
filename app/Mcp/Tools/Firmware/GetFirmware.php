<?php

namespace App\Mcp\Tools\Firmware;

use App\Mcp\Support\Presenter;
use App\Models\FirmwareRelease;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Restituisce un rilascio firmware completo: nome e note di rilascio (HTML) in tutte le lingue, versione, stato e file .bin per ciascun device code.')]
class GetFirmware extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['id' => ['required', 'integer']]);

        $release = FirmwareRelease::find($data['id']);

        if (! $release) {
            return Response::error("Rilascio firmware {$data['id']} non trovato.");
        }

        return Response::json(Presenter::firmware($release, withNotes: true));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('ID del rilascio firmware.')->required(),
        ];
    }
}
