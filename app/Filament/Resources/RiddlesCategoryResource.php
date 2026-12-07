<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Filament\Resources\RiddlesCategoryResource\Pages\ManageRiddlesCategories;
use App\Filament\Clusters\Riddles;
use App\Filament\Resources\RiddlesCategoryResource\Pages;
use App\Filament\Resources\RiddlesCategoryResource\RelationManagers;
use App\Models\RiddlesCategory;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class RiddlesCategoryResource extends Resource
{
    protected static ?string $model = RiddlesCategory::class;

    protected static ?string $cluster = Riddles::class;

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('riddles.category_plural');
    }
    public static function getModelLabel(): string
    {
        return __('riddles.category_singular');
    }
    public static function getPluralModelLabel(): string
    {
        return __('riddles.category_plural');
    }

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('riddles.category_singular'))
                    ->required()
                    ->maxLength(255),
                Select::make('locale')
                    ->label('Lingua')
                    ->options(config('freeclock.locales'))
                    ->default('it')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('riddles.category_singular'))
                    ->searchable(),
                TextColumn::make('locale')
                    ->label('Lingua')
                    ->badge()
                    ->sortable(),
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
            'index' => ManageRiddlesCategories::route('/'),
        ];
    }
}
