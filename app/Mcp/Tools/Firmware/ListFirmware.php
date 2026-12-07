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
#[Description('Elenca l\'archivio firmware, ordinato per dispositivo e versione decrescente. Per ogni device_code i dispositivi ricevono via OTA la versione attiva più alta.')]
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

        $query = Firmware::query()->orderBy('device_code')->orderByDesc('version');

        if (filled($data['device_code'] ?? null)) {
            $query->where('device_code', $data['device_code']);
        }

        if (array_key_exists('active', $data)) {
            $query->where('is_active', $data['active']);
        }

        $page = $query->paginate($data['per_page'] ?? 20, page: $data['page'] ?? 1);

        return Response::json([
            'total' => $page->total(),
            'page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'device_codes' => Firmware::query()->distinct()->orderBy('device_code')->pluck('device_code')->all(),
            'firmware' => $page->getCollection()->map(fn (Firmware $fw) => Presenter::firmware($fw))->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'device_code' => $schema->string()->description('Filtra per codice dispositivo.'),
            'active' => $schema->boolean()->description('true = solo pubblicati, false = solo non pubblicati.'),
            'page' => $schema->integer()->min(1)->description('Pagina (default 1).'),
            'per_page' => $schema->integer()->min(1)->max(50)->description('Elementi per pagina (default 20, max 50).'),
        ];
    }
}
