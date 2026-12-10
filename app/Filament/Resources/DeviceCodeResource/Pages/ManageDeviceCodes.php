<?php

namespace App\Filament\Resources\DeviceCodeResource\Pages;

use App\Filament\Resources\DeviceCodeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageDeviceCodes extends ManageRecords
{
    protected static string $resource = DeviceCodeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
