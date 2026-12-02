<?php

namespace App\Filament\Resources\SeoSettings\Schemas;

use App\Filament\Forms\SeoAudit;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SeoSettingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Homepage'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('home_meta_title_en')->maxLength(255)->live(debounce: 500),
                        TextInput::make('home_meta_title_ar')->maxLength(255)->live(debounce: 500),
                        Textarea::make('home_meta_description_en')->rows(3)->columnSpanFull()->live(debounce: 500),
                        Textarea::make('home_meta_description_ar')->rows(3)->columnSpanFull()->live(debounce: 500),
                        self::audit('home_seo_en', __('English SEO check'), 'home_meta_title_en', 'home_meta_description_en'),
                        self::audit('home_seo_ar', __('Arabic SEO check'), 'home_meta_title_ar', 'home_meta_description_ar'),
                    ]),
                Section::make(__('Shop catalog'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('shop_meta_title_en')->maxLength(255)->live(debounce: 500),
                        TextInput::make('shop_meta_title_ar')->maxLength(255)->live(debounce: 500),
                        Textarea::make('shop_meta_description_en')->rows(3)->columnSpanFull()->live(debounce: 500),
                        Textarea::make('shop_meta_description_ar')->rows(3)->columnSpanFull()->live(debounce: 500),
                        self::audit('shop_seo_en', __('English SEO check'), 'shop_meta_title_en', 'shop_meta_description_en'),
                        self::audit('shop_seo_ar', __('Arabic SEO check'), 'shop_meta_title_ar', 'shop_meta_description_ar'),
                    ]),
                Section::make(__('Special services page'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('services_meta_title_en')->maxLength(255)->live(debounce: 500),
                        TextInput::make('services_meta_title_ar')->maxLength(255)->live(debounce: 500),
                        Textarea::make('services_meta_description_en')->rows(3)->columnSpanFull()->live(debounce: 500),
                        Textarea::make('services_meta_description_ar')->rows(3)->columnSpanFull()->live(debounce: 500),
                        self::audit('services_seo_en', __('English SEO check'), 'services_meta_title_en', 'services_meta_description_en'),
                        self::audit('services_seo_ar', __('Arabic SEO check'), 'services_meta_title_ar', 'services_meta_description_ar'),
                    ]),
                Section::make(__('Product pages'))
                    ->description(__('Appended after product name in the browser title.'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('product_meta_title_suffix_en')->maxLength(255),
                        TextInput::make('product_meta_title_suffix_ar')->maxLength(255),
                    ]),
                Section::make(__('Open Graph'))
                    ->schema([
                        TextInput::make('og_image_url')->url()->maxLength(2048)->columnSpanFull(),
                    ]),
            ]);
    }

    private static function audit(string $name, string $label, string $title, string $description): SeoAudit
    {
        return SeoAudit::make($name)
            ->auditLabel($label)
            ->titleField($title)
            ->descriptionField($description);
    }
}
