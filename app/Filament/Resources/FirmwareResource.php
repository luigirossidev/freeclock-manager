<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FirmwareResource\Pages\CreateFirmware;
use App\Filament\Resources\FirmwareResource\Pages\EditFirmware;
use App\Filament\Resources\FirmwareResource\Pages\ListFirmware;
use App\Models\DeviceCode;
use App\Models\FirmwareRelease;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Rilasci firmware: un record per versione, con un file .bin per ogni device code.
 */
class FirmwareResource extends Resource
{
    protected static ?string $model = FirmwareRelease::class;

    /**
     * Mantiene l'URL storico /admin/firmware.
     */
    protected static ?string $slug = 'firmware';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-c-cube';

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
                TextInput::make('version')
                    ->label(__('firmware.version'))
                    ->required()
                    ->integer()
                    ->minValue(0)
                    ->unique(FirmwareRelease::class, 'version', ignoreRecord: true),
                Toggle::make('is_active')
                    ->label(__('firmware.is_active'))
                    ->helperText(__('firmware.is_active_help'))
                    ->live(),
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
                Repeater::make('files')
                    ->label(__('firmware.files'))
                    ->relationship()
                    ->schema([
                        Select::make('device_code_id')
                            ->label(__('firmware.device_code'))
                            ->relationship('deviceCode', 'code')
                            ->getOptionLabelFromRecordUsing(fn (DeviceCode $record): string => $record->getLabel())
                            ->searchable(['code', 'name'])
                            ->preload()
                            ->createOptionForm(DeviceCodeResource::formFields())
                            ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                            ->required(),
                        FileUpload::make('bin_file')
                            ->label(__('firmware.bin_file'))
                            ->disk('public')
                            ->directory('firmware')
                            ->downloadable()
                            ->required(),
                    ])
                    ->columns(2)
                    ->defaultItems(0)
                    ->addActionLabel(__('firmware.add_file'))
                    ->minItems(fn (Get $get): int => $get('is_active') ? 1 : 0)
                    ->validationMessages([
                        'min' => __('firmware.publish_requires_file'),
                    ])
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
                TextColumn::make('version')
                    ->label(__('firmware.version'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('files.deviceCode.code')
                    ->label(__('firmware.device_codes'))
                    ->badge(),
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
            ->defaultSort('version', 'desc')
            ->filters([
                SelectFilter::make('device_code')
                    ->label(__('firmware.device_code'))
                    ->options(fn (): array => DeviceCode::query()->orderBy('code')->pluck('code', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $query, string $deviceCodeId) => $query->whereHas('files', fn (Builder $files) => $files->where('device_code_id', $deviceCodeId)),
                    )),
                TernaryFilter::make('is_active')
                    ->label(__('firmware.is_active')),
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
