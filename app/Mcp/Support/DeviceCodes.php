<?php

namespace App\Mcp\Support;

use App\Models\DeviceCode;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Device code esposti via MCP: si usano solo quelli già registrati nel pannello admin.
 */
class DeviceCodes
{
    public static function existsRule(): Exists
    {
        return Rule::exists(DeviceCode::class, 'code');
    }

    public static function notFoundMessage(): string
    {
        $available = DeviceCode::query()->orderBy('code')->pluck('code')->implode(', ');

        return 'Device code non registrato. Disponibili: '.($available ?: 'nessuno').'. Usa list-device-codes; i nuovi si creano dal pannello admin.';
    }
}
