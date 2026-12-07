<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Actions\EditAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Filament\Resources\NewsResource\Pages\ListNews;
use App\Filament\Resources\NewsResource\Pages\CreateNews;
use App\Filament\Resources\NewsResource\Pages\EditNews;
use App\Filament\Resources\NewsResource\Pages;
use App\Models\News;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class NewsResource extends Resource
{
    protected static ?string $model = News::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-newspaper';

    public static function getNavigationLabel(): string
    {
        return __('news.archive');
    }

    public static function getModelLabel(): string
    {
        return __('news.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('news.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label(__('news.title'))
                    ->required()
                    ->maxLength(255)
                    ->translatableTabs(),
                DateTimePicker::make('published_at')
                    ->label(__('news.published_at'))
                    ->helperText('Lascia vuoto per salvare come bozza'),
                FileUpload::make('image')
                    ->disk('public')
                    ->label(__('news.image'))
                    ->image()
                    ->imageEditor()
                    ->imageResizeMode('cover')
                    ->imageResizeTargetWidth(1200)
                    ->imageResizeTargetHeight(800)
                    ->imageResizeUpscale(false)
                    ->directory('news')
                    ->columnSpanFull(),
                RichEditor::make('content')
                    ->label(__('news.content'))
                    ->required()
                    ->disableToolbarButtons([
                        'attachFiles',
                        //'codeBlock',
                    ])
                    ->translatableTabs()
                    ->columnSpanFull(),


            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')
                    ->disk('public')
                    ->label(__('news.image'))
                    ->circular(),
                TextColumn::make('title')
                    ->label(__('news.title'))
                    ->searchable()
                    ->limit(50),
                TextColumn::make('published_at')
                    ->label(__('news.published_at'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->placeholder(__('news.draft')),
                TextColumn::make('created_at')
                    ->label(__('news.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('news.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('published_at', 'desc')
            ->filters([
                Filter::make('published')
                    ->label(__('news.published'))
                    ->query(fn ($query) => $query->published()),
                Filter::make('draft')
                    ->label(__('news.draft'))
                    ->query(fn ($query) => $query->whereNull('published_at')),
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
            'index' => ListNews::route('/'),
            'create' => CreateNews::route('/create'),
            'edit' => EditNews::route('/{record}/edit'),
        ];
    }
}
