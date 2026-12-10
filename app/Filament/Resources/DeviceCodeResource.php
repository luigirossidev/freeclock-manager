<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DeviceCodeResource\Pages\ManageDeviceCodes;
use App\Models\DeviceCode;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DeviceCodeResource extends Resource
{
    protected static ?string $model = DeviceCode::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cpu-chip';

    public static function getNavigationLabel(): string
    {
        return __('firmware.device_codes');
    }

    public static function getModelLabel(): string
    {
        return __('firmware.device_code');
    }

    public static function getPluralModelLabel(): string
    {
        return __('firmware.device_codes');
    }

    /**
     * Campi del codice dispositivo, riusati anche per crearlo al volo dal form del rilascio.
     *
     * @return array<int, Component>
     */
    public static function formFields(): array
    {
        return [
            TextInput::make('code')
                ->label(__('firmware.device_code'))
                ->helperText(__('firmware.device_code_help'))
                ->required()
                ->maxLength(255)
                ->unique(DeviceCode::class, 'code', ignoreRecord: true),
            TextInput::make('name')
                ->label(__('firmware.device_name'))
                ->maxLength(255),
            Textarea::make('description')
                ->label(__('firmware.device_description'))
                ->columnSpanFull(),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(static::formFields());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(__('firmware.device_code'))
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('firmware.device_name'))
                    ->searchable(),
                TextColumn::make('firmware_files_count')
                    ->label(__('firmware.releases_count'))
                    ->counts('firmwareFiles')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label(__('firmware.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('code')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (DeviceCode $record): bool => $record->firmwareFiles()->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDeviceCodes::route('/'),
        ];
    }
}
