<?php

namespace App\Filament\Resources\BlogPosts\Tables;

use App\Filament\Support\TableSearch;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BlogPostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->searchable()
            ->searchUsing(fn (Builder $query, string $search): Builder => TableSearch::apply($query, $search, [
                'title',
                'slug',
                'excerpt',
            ]))
            ->columns([
                ImageColumn::make('cover_image_url')
                    ->label(__('Image'))
                    ->checkFileExistence(false)
                    ->square()
                    ->size(48),
                TextColumn::make('title')
                    ->label(__('Title'))
                    ->formatStateUsing(fn ($state, $record) => $record->getTranslation('title', 'en')),
                IconColumn::make('is_published')->label(__('Published'))->boolean(),
                TextColumn::make('published_at')->label(__('Publish date'))->dateTime()->sortable(),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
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
}
