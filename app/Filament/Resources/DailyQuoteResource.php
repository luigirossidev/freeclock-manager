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
use App\Filament\Resources\DailyQuoteResource\Pages\ManageDailyQuotes;
use App\Filament\Clusters\Quotes;
use App\Filament\Resources\DailyQuoteResource\Pages;
use App\Filament\Resources\DailyQuoteResource\RelationManagers;
use App\Models\DailyQuote;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Malzariey\FilamentDaterangepickerFilter\Filters\DateRangeFilter;

class DailyQuoteResource extends Resource
{
    protected static ?string $model = DailyQuote::class;

    protected static ?string $cluster = Quotes::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-c-calendar-days';
    protected static ?int $navigationSort = 3;

    public static function getNavigationLabel(): string
    {
        return __('quotes.daily_plural');
    }
    public static function getModelLabel(): string
    {
        return __('quotes.daily_singular');
    }
    public static function getPluralModelLabel(): string
    {
        return __('quotes.daily_plural');
    }




    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('day')
                    ->label(__('quotes.form_day'))
                    ->required()
                    ->columnSpan(1),
                Select::make('locale')
                    ->label('Lingua')
                    ->options(config('freeclock.locales'))
                    ->default('it')
                    ->required()
                    ->columnSpan(1),
                Select::make('quote_id')
                    ->label(__('quotes.single'))
                    ->native(false)
                    ->required()
                    ->searchable()
                    ->relationship('quote', 'quote')
                    ->columnSpan(2),
            ])->columns(4);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('day')
                    ->label(__('quotes.form_day'))
                    ->date("l d/m/Y")
                    ->sortable(),
                TextColumn::make('locale')
                    ->label('Lingua')
                    ->badge()
                    ->sortable(),
                TextColumn::make('quote.quote')
                    ->label(__('quotes.single'))
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label(__('quotes.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('quotes.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                DateRangeFilter::make('day')
                    ->label(__('quotes.form_day'))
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
            'index' => ManageDailyQuotes::route('/'),
        ];
    }
}
