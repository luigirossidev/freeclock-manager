<?php

namespace App\Mcp\Tools\Firmware;

use App\Mcp\Support\Presenter;
use App\Models\DeviceCode;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Elenca i device code registrati, a cui si possono associare i file .bin dei rilasci firmware. I nuovi device code si creano dal pannello admin.')]
class ListDeviceCodes extends Tool
{
    public function handle(Request $request): Response
    {
        return Response::json([
            'device_codes' => DeviceCode::query()->orderBy('code')->get()
                ->map(fn (DeviceCode $deviceCode) => Presenter::deviceCode($deviceCode))
                ->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
