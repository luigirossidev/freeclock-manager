<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\RichEditor;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Actions\EditAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Filament\Resources\FirmwareResource\Pages\ListFirmware;
use App\Filament\Resources\FirmwareResource\Pages\CreateFirmware;
use App\Filament\Resources\FirmwareResource\Pages\EditFirmware;
use App\Filament\Resources\FirmwareResource\Pages;
use App\Filament\Resources\FirmwareResource\RelationManagers;
use App\Models\Firmware;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class FirmwareResource extends Resource
{
    protected static ?string $model = Firmware::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-c-cube';

    public static function getNavigationLabel(): string
    {
        return __('firmware.archive');
    }
    public static function getModelLabel(): string
    {
        return __('firmware.single');
    }
    public static function getPluralModelLabel(): string
    {
        return __('firmware.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('firmware.name'))
                    ->required()
                    ->maxLength(255)
                    ->translatableTabs(),
                TextInput::make('device_code')
                    ->label(__('firmware.device_code'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('version')
                    ->label(__('firmware.version'))
                    ->required()
                    ->numeric(),
                FileUpload::make('bin_file')
                    ->disk('public')
                    ->label(__('firmware.bin_file'))
                    ->required()
                    ->downloadable()
                ,
                Toggle::make('is_active')
                    ->label(__('firmware.is_active'))
                    ->required(),
                RichEditor::make('notes')
                    ->label(__('firmware.notes'))
                    ->disableToolbarButtons([
                        'attachFiles',
                        'codeBlock',
                        'link',
                        'h2', 'h3',
                        'undo', 'redo',
                    ])
                    ->translatableTabs()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('firmware.name'))
                    ->searchable(),
                TextColumn::make('device_code')
                    ->label(__('firmware.device_code'))
                    ->searchable(),
                TextColumn::make('version')
                    ->label(__('firmware.version'))
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('firmware.is_active'))
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label(__('firmware.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('firmware.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFirmware::route('/'),
            'create' => CreateFirmware::route('/create'),
            'edit' => EditFirmware::route('/{record}/edit'),
        ];
    }
}
