<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Filament\Forms\SeoAudit;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Nomanur\FilamentSeoPro\Forms\SeoSection;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Category'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name.en')->label(__('Name (English)'))->required()->maxLength(255)->live(debounce: 500),
                        TextInput::make('name.ar')->label(__('Name (Arabic)'))->required()->maxLength(255)->live(debounce: 500),
                        TextInput::make('slug.en')->label(__('Slug (English)'))->maxLength(255)->live(debounce: 500),
                        TextInput::make('slug.ar')->label(__('Slug (Arabic)'))->maxLength(255)->live(debounce: 500),
                        Toggle::make('is_active')->default(true),
                    ]),
                SeoSection::make()
                    ->collapsed(false)
                    ->titleField('name.en')
                    ->slugField('slug.en'),
                SeoAudit::make('category_seo')
                    ->auditLabel(__('SEO check'))
                    ->titleField('seo.title')
                    ->fallbackTitleField('name.en')
                    ->descriptionField('seo.description')
                    ->slugField('slug.en')
                    ->keywordField('seo.focus_keyword'),
            ]);
    }
}
