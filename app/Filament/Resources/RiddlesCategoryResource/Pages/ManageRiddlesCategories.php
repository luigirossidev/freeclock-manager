<?php

namespace App\Filament\Resources\RiddlesCategoryResource\Pages;

use Filament\Actions\CreateAction;
use App\Filament\Resources\RiddlesCategoryResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageRiddlesCategories extends ManageRecords
{
    protected static string $resource = RiddlesCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
