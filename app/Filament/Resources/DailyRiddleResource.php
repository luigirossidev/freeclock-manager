<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Filament\Resources\DailyRiddleResource\Pages\ManageDailyRiddles;
use App\Filament\Clusters\Riddles;
use App\Filament\Resources\DailyRiddleResource\Pages;
use App\Filament\Resources\DailyRiddleResource\RelationManagers;
use App\Models\DailyRiddle;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Malzariey\FilamentDaterangepickerFilter\Filters\DateRangeFilter;

class DailyRiddleResource extends Resource
{
    protected static ?string $model = DailyRiddle::class;

    protected static ?string $cluster = Riddles::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-c-calendar-days';
    protected static ?int $navigationSort = 3;

    public static function getNavigationLabel(): string
    {
        return __('riddles.daily_plural');
    }
    public static function getModelLabel(): string
    {
        return __('riddles.daily_singular');
    }
    public static function getPluralModelLabel(): string
    {
        return __('riddles.daily_plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('day')
                    ->label(__('riddles.form_day'))
                    ->required()
                    ->columnSpan(1),
                Select::make('locale')
                    ->label('Lingua')
                    ->options(config('freeclock.locales'))
                    ->default('it')
                    ->required()
                    ->columnSpan(1),
                Select::make('riddle_id')
                    ->label(__('riddles.single'))
                    ->native(false)
                    ->required()
                    ->searchable()
                    ->relationship('riddle', 'riddle')
                    ->columnSpan(2),
            ])->columns(4);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('day')
                    ->label(__('riddles.form_day'))
                    ->date("l d/m/Y")
                    ->sortable(),
                TextColumn::make('locale')
                    ->label('Lingua')
                    ->badge()
                    ->sortable(),
                TextColumn::make('riddle.riddle')
                    ->label(__('riddles.single'))
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label(__('riddles.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('riddles.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                DateRangeFilter::make('day')
                    ->label(__('riddles.form_day'))
                    ->withIndicator(),
                SelectFilter::make('locale')
                    ->label('Lingua')
                    ->options(config('freeclock.locales')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDailyRiddles::route('/'),
        ];
    }
}
