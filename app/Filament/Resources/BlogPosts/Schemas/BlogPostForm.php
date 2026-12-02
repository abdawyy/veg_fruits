<?php

namespace App\Filament\Resources\BlogPosts\Schemas;

use App\Filament\Forms\SeoAudit;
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
                        TextInput::make('title.en')->label(__('Title (English)'))->required()->maxLength(255)->live(debounce: 500),
                        TextInput::make('title.ar')->label(__('Title (Arabic)'))->required()->maxLength(255)->live(debounce: 500),
                        TextInput::make('slug.en')->label(__('Slug (English)'))->maxLength(255)->live(debounce: 500),
                        TextInput::make('slug.ar')->label(__('Slug (Arabic)'))->maxLength(255)->live(debounce: 500),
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
                        Textarea::make('excerpt.en')->label(__('Excerpt (English)'))->rows(3)->live(debounce: 500),
                        Textarea::make('excerpt.ar')->label(__('Excerpt (Arabic)'))->rows(3)->live(debounce: 500),
                    ]),
                Section::make(__('Article body'))
                    ->description(__('Use the link button for a link and the image button to upload a picture into the article. The cover image above is separate.'))
                    ->columns(1)
                    ->schema([
                        self::articleBody('body.en', __('Body (English)')),
                        self::articleBody('body.ar', __('Body (Arabic)')),
                    ]),
                Section::make(__('SEO'))
                    ->description(__('Search title and description for Arabic and English. The check below updates as you type. Empty SEO fields fall back to the article title and excerpt. Meta settings under this section store the canonical URL, robots, social cards, and schema.'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('meta_title.en')->label(__('SEO title (English)'))->maxLength(255)->live(debounce: 500),
                        TextInput::make('meta_title.ar')->label(__('SEO title (Arabic)'))->maxLength(255)->live(debounce: 500),
                        Textarea::make('meta_description.en')->label(__('SEO description (English)'))->rows(3)->columnSpanFull()->live(debounce: 500),
                        Textarea::make('meta_description.ar')->label(__('SEO description (Arabic)'))->rows(3)->columnSpanFull()->live(debounce: 500),
                        self::audit('blog_seo_en', __('English SEO check'), 'en'),
                        self::audit('blog_seo_ar', __('Arabic SEO check'), 'ar'),
                    ]),
                SeoSection::make()
                    ->collapsed(false)
                    ->titleField('title.en')
                    ->slugField('slug.en')
                    ->contentField('body.en'),
            ]);
    }

    private static function articleBody(string $name, string $label): RichEditor
    {
        return RichEditor::make($name)
            ->label($label)
            ->toolbarButtons([
                ['bold', 'italic', 'underline', 'strike', 'link'],
                ['h2', 'h3'],
                ['blockquote', 'bulletList', 'orderedList'],
                ['attachFiles', 'undo', 'redo'],
            ])
            ->fileAttachmentsDisk('public')
            ->fileAttachmentsDirectory('blog/content')
            ->fileAttachmentsVisibility('public')
            ->live(onBlur: true)
            ->columnSpanFull();
    }

    private static function audit(string $name, string $label, string $locale): SeoAudit
    {
        return SeoAudit::make($name)
            ->auditLabel($label)
            ->titleField('meta_title.'.$locale)
            ->fallbackTitleField('title.'.$locale)
            ->descriptionField('meta_description.'.$locale)
            ->fallbackDescriptionField('excerpt.'.$locale)
            ->contentField('body.'.$locale)
            ->slugField('slug.'.$locale)
            ->keywordField('seo.focus_keyword');
    }
}
