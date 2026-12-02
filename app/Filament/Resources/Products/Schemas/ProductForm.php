<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Filament\Forms\SeoAudit;
use App\Models\Category;
use App\Models\PackagingType;
use App\Models\PreparationService;
use App\Models\Product;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Nomanur\FilamentSeoPro\Forms\SeoSection;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Core'))
                    ->columns(2)
                    ->schema([
                        Select::make('category_id')
                            ->label(__('Category'))
                            ->relationship('category', null, fn ($query) => $query->orderBy('id'))
                            ->getOptionLabelFromRecordUsing(fn (Category $c) => $c->getTranslation('name', 'en').' / '.$c->getTranslation('name', 'ar'))
                            ->searchable()
                            ->required(),
                        TextInput::make('sku')
                            ->label(__('SKU'))
                            ->required()
                            ->maxLength(64)
                            ->unique(ignoreRecord: true),
                        Toggle::make('is_active')->default(true),
                        Toggle::make('track_stock')->label(__('Track stock')),
                        TextInput::make('stock_quantity')
                            ->numeric()
                            ->label(__('Stock quantity'))
                            ->visible(fn ($get) => (bool) $get('track_stock')),
                        TextInput::make('min_order_quantity')
                            ->numeric()
                            ->label(__('Minimum order quantity'))
                            ->helperText(__('Leave empty for the shop default (0.25 kg, 1 gram, or 1 piece), measured in the selling unit.'))
                            ->minValue(0)
                            ->nullable(),
                    ]),
                Section::make(__('Names & slugs'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name.en')->label(__('Name (English)'))->required()->maxLength(255)->live(debounce: 500),
                        TextInput::make('name.ar')->label(__('Name (Arabic)'))->required()->maxLength(255)->live(debounce: 500),
                        TextInput::make('slug.en')->label(__('Slug (English)'))->maxLength(255)->live(debounce: 500),
                        TextInput::make('slug.ar')->label(__('Slug (Arabic)'))->maxLength(255)->live(debounce: 500),
                    ]),
                Section::make(__('Descriptions'))
                    ->columns(1)
                    ->schema([
                        Textarea::make('description.en')->label(__('Description (English)'))->rows(3)->live(debounce: 500),
                        Textarea::make('description.ar')->label(__('Description (Arabic)'))->rows(3)->live(debounce: 500),
                    ]),
                Section::make(__('SEO guide'))
                    ->description(__('Bilingual search title and buying guide shown on the product page. The short description above stays the search snippet. The check scores the title, description, and guide.'))
                    ->columns(1)
                    ->schema([
                        TextInput::make('seo_keyword.en')->label(__('Keyword (English)'))->maxLength(255)->live(debounce: 500),
                        TextInput::make('seo_keyword.ar')->label(__('Keyword (Arabic)'))->maxLength(255)->live(debounce: 500),
                        TextInput::make('seo_title.en')->label(__('SEO title (English)'))->maxLength(255)->live(debounce: 500),
                        TextInput::make('seo_title.ar')->label(__('SEO title (Arabic)'))->maxLength(255)->live(debounce: 500),
                        Textarea::make('seo_article.en')->label(__('Guide (English)'))->rows(8)->live(debounce: 500),
                        Textarea::make('seo_article.ar')->label(__('Guide (Arabic)'))->rows(8)->live(debounce: 500),
                        SeoAudit::make('product_seo_en')
                            ->auditLabel(__('English SEO check'))
                            ->titleField('seo_title.en')
                            ->fallbackTitleField('name.en')
                            ->descriptionField('description.en')
                            ->contentField('seo_article.en')
                            ->slugField('slug.en')
                            ->keywordField('seo_keyword.en'),
                        SeoAudit::make('product_seo_ar')
                            ->auditLabel(__('Arabic SEO check'))
                            ->titleField('seo_title.ar')
                            ->fallbackTitleField('name.ar')
                            ->descriptionField('description.ar')
                            ->contentField('seo_article.ar')
                            ->slugField('slug.ar')
                            ->keywordField('seo_keyword.ar'),
                    ]),
                SeoSection::make()
                    ->titleField('name.en')
                    ->slugField('slug.en')
                    ->contentField('seo_article.en'),
                Section::make(__('Pricing'))
                    ->description(__('A product can be local, imported, or both. Each source has its own price, and a missing price is not taken from the other source.'))
                    ->columns(2)
                    ->schema([
                        Toggle::make('is_local')
                            ->label(__('Local'))
                            ->default(true)
                            ->live(),
                        Toggle::make('is_imported')
                            ->label(__('Imported'))
                            ->default(false)
                            ->live(),
                        Select::make('unit')
                            ->label(__('Selling unit'))
                            ->options([
                                'kg' => __('Kilogram'),
                                'gram' => __('Gram'),
                                'piece' => __('Piece'),
                            ])
                            ->default('kg')
                            ->selectablePlaceholder(false)
                            ->required()
                            ->live()
                            ->afterStateHydrated(function (Select $component): void {
                                if (blank($component->getState())) {
                                    $component->state(Product::UNIT_KG);
                                }
                            })
                            ->afterStateUpdated(function ($state, $set): void {
                                if ($state === 'piece') {
                                    $set('sell_by_piece', true);
                                }
                                if ($state === 'gram') {
                                    $set('sell_by_piece', false);
                                }
                            }),
                        Toggle::make('sell_by_piece')
                            ->label(__('Also sell by piece'))
                            ->live()
                            ->visible(fn ($get): bool => ($get('unit') ?? 'kg') === 'kg'),
                        TextInput::make('price_per_kg')
                            ->label(__('Local price per kg'))
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(fn ($get): bool => (bool) $get('is_local') && ($get('unit') ?? 'kg') === 'kg')
                            ->visible(fn ($get): bool => (bool) $get('is_local') && ($get('unit') ?? 'kg') === 'kg'),
                        TextInput::make('imported_price_per_kg')
                            ->label(__('Imported price per kg'))
                            ->numeric()
                            ->minValue(0)
                            ->required(fn ($get): bool => (bool) $get('is_imported') && ($get('unit') ?? 'kg') === 'kg')
                            ->visible(fn ($get): bool => (bool) $get('is_imported') && ($get('unit') ?? 'kg') === 'kg'),
                        TextInput::make('price_per_gram')
                            ->label(__('Local price per gram'))
                            ->numeric()
                            ->minValue(0)
                            ->required(fn ($get): bool => (bool) $get('is_local') && $get('unit') === 'gram')
                            ->visible(fn ($get): bool => (bool) $get('is_local') && $get('unit') === 'gram'),
                        TextInput::make('imported_price_per_gram')
                            ->label(__('Imported price per gram'))
                            ->numeric()
                            ->minValue(0)
                            ->required(fn ($get): bool => (bool) $get('is_imported') && $get('unit') === 'gram')
                            ->visible(fn ($get): bool => (bool) $get('is_imported') && $get('unit') === 'gram'),
                        TextInput::make('price_per_piece')
                            ->label(__('Local price per piece'))
                            ->numeric()
                            ->minValue(0)
                            ->required(fn ($get): bool => (bool) $get('is_local') && ($get('unit') === 'piece' || (bool) $get('sell_by_piece')))
                            ->visible(fn ($get): bool => (bool) $get('is_local') && ($get('unit') === 'piece' || (($get('unit') ?? 'kg') === 'kg' && (bool) $get('sell_by_piece')))),
                        TextInput::make('imported_price_per_piece')
                            ->label(__('Imported price per piece'))
                            ->numeric()
                            ->minValue(0)
                            ->required(fn ($get): bool => (bool) $get('is_imported') && ($get('unit') === 'piece' || (bool) $get('sell_by_piece')))
                            ->visible(fn ($get): bool => (bool) $get('is_imported') && ($get('unit') === 'piece' || (($get('unit') ?? 'kg') === 'kg' && (bool) $get('sell_by_piece')))),
                    ]),
                Section::make(__('Media'))
                    ->description(__('Upload a file or paste an image URL (upload is shown first on the shop).'))
                    ->schema([
                        Placeholder::make('current_image_preview')
                            ->label(__('Current image (as shown on the shop)'))
                            ->visible(fn (string $operation): bool => $operation === 'edit')
                            ->content(function (?Product $record): HtmlString|string {
                                $url = $record?->display_image_url;
                                if (! $url) {
                                    return '—';
                                }

                                return new HtmlString(
                                    '<img src="'.e($url).'" alt="" style="max-height:12rem;border-radius:0.5rem;object-fit:cover">'
                                );
                            })
                            ->columnSpanFull(),
                        FileUpload::make('image_path')
                            ->label(__('Product image (upload)'))
                            ->image()
                            ->disk('public')
                            ->directory('products')
                            ->visibility('public')
                            ->maxSize(5120)
                            ->imagePreviewHeight('200')
                            ->openable()
                            ->downloadable()
                            ->nullable()
                            ->columnSpanFull(),
                        TextInput::make('image_url')
                            ->label(__('Image URL (optional)'))
                            ->url()
                            ->maxLength(2048)
                            ->columnSpanFull(),
                    ]),
                Section::make(__('Analytics'))
                    ->description(__('Counts update when customers open this product on the shop or mobile API.'))
                    ->columns(2)
                    ->visible(fn (string $operation): bool => $operation === 'edit')
                    ->schema([
                        Placeholder::make('analytics_total_views')
                            ->label(__('Total page views'))
                            ->content(fn (?Product $record): string => $record ? number_format((int) $record->view_count) : '—'),
                        Placeholder::make('analytics_unique_visitors')
                            ->label(__('Unique visitors'))
                            ->content(function (?Product $record): string {
                                if (! $record) {
                                    return '—';
                                }

                                return number_format($record->unique_visitors_count ?? $record->productViews()->distinct('session_id')->count('session_id'));
                            }),
                        Placeholder::make('analytics_views_7d')
                            ->label(__('Views (last 7 days)'))
                            ->content(function (?Product $record): string {
                                if (! $record) {
                                    return '—';
                                }

                                $count = $record->product_views_7d ?? $record->productViews()->where('visited_at', '>=', now()->subDays(7))->count();

                                return number_format((int) $count);
                            }),
                        Placeholder::make('analytics_views_30d')
                            ->label(__('Views (last 30 days)'))
                            ->content(function (?Product $record): string {
                                if (! $record) {
                                    return '—';
                                }

                                $count = $record->product_views_30d ?? $record->productViews()->where('visited_at', '>=', now()->subDays(30))->count();

                                return number_format((int) $count);
                            }),
                        Placeholder::make('analytics_sold_kg')
                            ->label(__('Sold (kg)'))
                            ->content(function (?Product $record): string {
                                if (! $record) {
                                    return '—';
                                }

                                $sold = $record->sold_kg_total ?? $record->orderItems()->sum('quantity');

                                return number_format((float) $sold, 2);
                            }),
                    ]),
                Section::make(__('Special services (per product)'))
                    ->description(__('Toggle which preparation add-ons and packaging options apply to this product. Define catalog-wide services under “Preparation services” and “Packaging types”.'))
                    ->schema([
                        CheckboxList::make('preparationServices')
                            ->label(__('Preparation services'))
                            ->relationship(
                                name: 'preparationServices',
                                modifyQueryUsing: fn ($query) => $query->where('is_active', true)->orderBy('sort_order'),
                            )
                            ->getOptionLabelFromRecordUsing(function (PreparationService $r): string {
                                $suffix = $r->surcharge_is_percent
                                    ? (string) $r->surcharge_amount.'%'
                                    : (string) $r->surcharge_amount.' EGP';

                                return $r->getTranslation('name', 'en').' ('.$suffix.')';
                            })
                            ->columns(2)
                            ->gridDirection('row')
                            ->columnSpanFull(),
                        CheckboxList::make('packagingTypes')
                            ->label(__('Packaging types'))
                            ->relationship(
                                name: 'packagingTypes',
                                modifyQueryUsing: fn ($query) => $query->where('is_active', true)->orderBy('sort_order'),
                            )
                            ->getOptionLabelFromRecordUsing(function (PackagingType $r): string {
                                $suffix = $r->surcharge_is_percent
                                    ? (string) $r->surcharge_amount.'%'
                                    : (string) $r->surcharge_amount.' EGP';

                                return $r->getTranslation('name', 'en').' ('.$suffix.')';
                            })
                            ->columns(2)
                            ->gridDirection('row')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
