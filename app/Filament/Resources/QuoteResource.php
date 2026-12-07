<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Filament\Resources\QuoteResource\Pages\ManageQuotes;
use App\Filament\Clusters\Quotes;
use App\Filament\Resources\QuoteResource\Pages;
use App\Filament\Resources\QuoteResource\RelationManagers;
use App\Models\Quote;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class QuoteResource extends Resource
{
    protected static ?string $model = Quote::class;

    protected static ?string $cluster = Quotes::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-archive-box';
    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('quotes.archive');
    }
    public static function getModelLabel(): string
    {
        return __('quotes.single');
    }
    public static function getPluralModelLabel(): string
    {
        return __('quotes.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('quote')
                    ->label(__('quotes.single'))
                    ->required()
                    ->maxLength(255),
                Select::make('category_id')
                    ->label(__('quotes.form_category'))
                    ->required()
                    ->native(false)
                    ->preload()
                    ->relationship('category', 'name')
                    ->createOptionForm([
                        TextInput::make('name')
                            ->autofocus()
                            ->required()
                            ->label(__('quotes.category_singular')),
                        Select::make('locale')
                            ->label('Lingua')
                            ->options(config('freeclock.locales'))
                            ->default('it')
                            ->required(),
                    ]),

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('quote')
                    ->label(__('quotes.single'))
                    ->searchable(),
                TextColumn::make('category.name')
                    ->label(__('quotes.form_category'))
                    ->sortable(),
                TextColumn::make('category.locale')
                    ->label('Lingua')
                    ->badge()
                    ->sortable(),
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
                SelectFilter::make('category')
                    ->label(__('quotes.form_categories'))
                    ->multiple()
                    ->preload()
                    ->relationship('category', 'name'),
                SelectFilter::make('locale')
                    ->label('Lingua')
                    ->options(config('freeclock.locales'))
                    ->query(fn (Builder $query, array $data) =>
                        $data['value'] ? $query->whereHas('category', fn ($q) => $q->where('locale', $data['value'])) : $query
                    ),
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
            'index' => ManageQuotes::route('/'),
        ];
    }
}
