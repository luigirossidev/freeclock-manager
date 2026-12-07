<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Filament\Resources\RiddleResource\Pages\ManageRiddles;
use App\Filament\Clusters\Riddles;
use App\Filament\Resources\RiddleResource\Pages;
use App\Filament\Resources\RiddleResource\RelationManagers;
use App\Models\Riddle;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class RiddleResource extends Resource
{
    protected static ?string $model = Riddle::class;

    protected static ?string $cluster = Riddles::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-archive-box';
    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('riddles.archive');
    }
    public static function getModelLabel(): string
    {
        return __('riddles.single');
    }
    public static function getPluralModelLabel(): string
    {
        return __('riddles.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('riddle')
                    ->label(__('riddles.single'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('answer')
                    ->label(__('riddles.answer'))
                    ->required()
                    ->maxLength(255),
                Select::make('category_id')
                    ->label(__('riddles.form_category'))
                    ->required()
                    ->native(false)
                    ->preload()
                    ->relationship('category', 'name')
                    ->createOptionForm([
                        TextInput::make('name')
                            ->autofocus()
                            ->required()
                            ->label(__('riddles.category_singular')),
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
                TextColumn::make('riddle')
                    ->label(__('riddles.single'))
                    ->searchable(),
                TextColumn::make('category.name')
                    ->label(__('riddles.form_category'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('category.locale')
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
                SelectFilter::make('category')
                    ->label(__('riddles.form_categories'))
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
            'index' => ManageRiddles::route('/'),
        ];
    }
}
