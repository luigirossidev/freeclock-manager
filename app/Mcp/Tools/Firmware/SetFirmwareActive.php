<?php

namespace App\Mcp\Tools\Firmware;

use App\Mcp\Support\Presenter;
use App\Models\Firmware;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Pubblica (active=true) o ritira (active=false) un firmware per gli aggiornamenti OTA. Attenzione: i dispositivi con quel device_code scaricano la versione attiva più alta. Usala solo quando l\'utente lo chiede esplicitamente.')]
class SetFirmwareActive extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'id' => ['required', 'integer'],
            'active' => ['required', 'boolean'],
        ]);

        $firmware = Firmware::find($data['id']);

        if (! $firmware) {
            return Response::error("Firmware {$data['id']} non trovato.");
        }

        $firmware->is_active = $data['active'];
        $firmware->save();

        $latest = Firmware::where('device_code', $firmware->device_code)
            ->where('is_active', true)
            ->orderByDesc('version')
            ->first();

        return Response::json([
            ...Presenter::firmware($firmware->fresh()),
            'ota_version_now_served' => $latest ? (int) $latest->version : null,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('ID del firmware.')->required(),
            'active' => $schema->boolean()->description('true = pubblicato per OTA, false = ritirato.')->required(),
        ];
    }
}
