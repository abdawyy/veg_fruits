<?php

namespace App\Filament\Resources\BlogPosts\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Nomanur\FilamentSeoPro\Forms\SeoSection;

class BlogPostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Article'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('title.en')->label(__('Title (English)'))->required()->maxLength(255),
                        TextInput::make('title.ar')->label(__('Title (Arabic)'))->required()->maxLength(255),
                        TextInput::make('slug.en')->label(__('Slug (English)'))->maxLength(255),
                        TextInput::make('slug.ar')->label(__('Slug (Arabic)'))->maxLength(255),
                        TextInput::make('author_name')->label(__('Author'))->maxLength(120),
                        Toggle::make('show_author')->label(__('Show author'))->default(true),
                        Toggle::make('show_date')->label(__('Show date'))->default(true),
                        Toggle::make('is_published')->label(__('Published'))->default(false),
                        DateTimePicker::make('published_at')->label(__('Publish date'))->seconds(false),
                        FileUpload::make('image_path')
                            ->label(__('Cover image'))
                            ->image()
                            ->disk('public')
                            ->directory('blog')
                            ->visibility('public')
                            ->maxSize(5120)
                            ->imagePreviewHeight('160')
                            ->nullable()
                            ->columnSpanFull(),
                    ]),
                Section::make(__('Excerpt'))
                    ->columns(1)
                    ->schema([
                        Textarea::make('excerpt.en')->label(__('Excerpt (English)'))->rows(3),
                        Textarea::make('excerpt.ar')->label(__('Excerpt (Arabic)'))->rows(3),
                    ]),
                Section::make(__('Article body'))
                    ->description(__('Write the article, add links in the text, and insert images from the toolbar.'))
                    ->columns(1)
                    ->schema([
                        RichEditor::make('body.en')
                            ->label(__('Body (English)'))
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('blog/content')
                            ->fileAttachmentsVisibility('public')
                            ->columnSpanFull(),
                        RichEditor::make('body.ar')
                            ->label(__('Body (Arabic)'))
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('blog/content')
                            ->fileAttachmentsVisibility('public')
                            ->columnSpanFull(),
                    ]),
                Section::make(__('SEO'))
                    ->description(__('Arabic and English search title and description. The SEO tools below add the Google preview, score, social cards, and schema.'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('meta_title.en')->label(__('SEO title (English)'))->maxLength(255),
                        TextInput::make('meta_title.ar')->label(__('SEO title (Arabic)'))->maxLength(255),
                        Textarea::make('meta_description.en')->label(__('SEO description (English)'))->rows(3)->columnSpanFull(),
                        Textarea::make('meta_description.ar')->label(__('SEO description (Arabic)'))->rows(3)->columnSpanFull(),
                    ]),
                SeoSection::make()
                    ->titleField('title.en')
                    ->slugField('slug.en')
                    ->contentField('body.en'),
            ]);
    }
}
