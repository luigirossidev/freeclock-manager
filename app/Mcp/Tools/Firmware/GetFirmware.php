<?php

namespace App\Mcp\Tools\Firmware;

use App\Mcp\Support\Presenter;
use App\Models\Firmware;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Restituisce un firmware completo: nome e note di rilascio (HTML) in tutte le lingue, dispositivo, versione, stato e file .bin.')]
class GetFirmware extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['id' => ['required', 'integer']]);

        $firmware = Firmware::find($data['id']);

        if (! $firmware) {
            return Response::error("Firmware {$data['id']} non trovato.");
        }

        return Response::json(Presenter::firmware($firmware, withNotes: true));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('ID del firmware.')->required(),
        ];
    }
}
