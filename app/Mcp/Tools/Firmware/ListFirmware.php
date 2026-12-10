<?php

namespace App\Mcp\Tools\Firmware;

use App\Mcp\Support\Presenter;
use App\Models\DeviceCode;
use App\Models\FirmwareRelease;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Elenca i rilasci firmware, per versione decrescente. Ogni rilascio ha un file .bin per ciascun device code supportato; per ogni device code i dispositivi ricevono via OTA il rilascio pubblicato con la versione più alta che ha un file per loro.')]
class ListFirmware extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'device_code' => ['sometimes', 'nullable', 'string', 'max:255'],
            'active' => ['sometimes', 'boolean'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $query = FirmwareRelease::query()->with('files.deviceCode')->orderByDesc('version');

        if (filled($data['device_code'] ?? null)) {
            $query->whereHas('files.deviceCode', fn (Builder $deviceCodes) => $deviceCodes->where('code', $data['device_code']));
        }

        if (array_key_exists('active', $data)) {
            $query->where('is_active', $data['active']);
        }

        $page = $query->paginate($data['per_page'] ?? 20, page: $data['page'] ?? 1);

        return Response::json([
            'total' => $page->total(),
            'page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'device_codes' => DeviceCode::query()->orderBy('code')->pluck('code')->all(),
            'firmware' => $page->getCollection()->map(fn (FirmwareRelease $release) => Presenter::firmware($release))->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'device_code' => $schema->string()->description('Solo i rilasci con un file per questo codice dispositivo.'),
            'active' => $schema->boolean()->description('true = solo pubblicati, false = solo bozze.'),
            'page' => $schema->integer()->min(1)->description('Pagina (default 1).'),
            'per_page' => $schema->integer()->min(1)->max(50)->description('Elementi per pagina (default 20, max 50).'),
        ];
    }
}
