<?php

namespace App\Models;

use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Nomanur\FilamentSeoPro\Traits\HasSeo;
use Spatie\Translatable\HasTranslations;

class BlogPost extends Model
{
    use HasSeo;
    use HasTranslations;

    /** @var list<string> */
    public array $translatable = [
        'title',
        'slug',
        'excerpt',
        'body',
        'meta_title',
        'meta_description',
    ];

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'body',
        'meta_title',
        'meta_description',
        'image_path',
        'author_name',
        'show_author',
        'show_date',
        'is_published',
        'published_at',
    ];

    protected static function booted(): void
    {
        static::saving(function (BlogPost $post): void {
            $post->fillMissingSlugs();

            if ($post->is_published && $post->published_at === null) {
                $post->published_at = now();
            }

            if (! $post->isDirty('image_path')) {
                return;
            }

            $original = $post->getOriginal('image_path');
            if ($original && $original !== $post->image_path && Storage::disk('public')->exists($original)) {
                Storage::disk('public')->delete($original);
            }
        });

        static::deleting(function (BlogPost $post): void {
            if ($post->image_path && Storage::disk('public')->exists($post->image_path)) {
                Storage::disk('public')->delete($post->image_path);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'show_author' => 'boolean',
            'show_date' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function getRouteKey(): string
    {
        $slug = trim((string) $this->getTranslation('slug', 'en', false));

        return $slug !== '' ? $slug : (string) $this->getKey();
    }

    public function resolveRouteBinding($value, $field = null): ?self
    {
        return static::query()
            ->where(function (Builder $query) use ($value): void {
                $query->where('slug->en', $value)->orWhere('slug->ar', $value);
            })
            ->first();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(BlogComment::class);
    }

    public function visibleComments(): HasMany
    {
        return $this->comments()->where('is_visible', true)->orderBy('id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->where(function (Builder $query): void {
                $query->whereNull('published_at')->orWhere('published_at', '<=', now());
            });
    }

    public function isPublished(): bool
    {
        if (! $this->is_published) {
            return false;
        }

        return $this->published_at === null || $this->published_at->lte(now());
    }

    public function seoTitle(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $custom = trim((string) $this->getTranslation('meta_title', $locale, false));
        if ($custom !== '') {
            return $custom;
        }

        $fromTool = trim((string) ($this->seo?->title ?? ''));

        return $fromTool !== '' ? $fromTool : (string) $this->getTranslation('title', $locale);
    }

    public function seoDescription(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $custom = trim((string) $this->getTranslation('meta_description', $locale, false));
        if ($custom !== '') {
            return $custom;
        }

        $fromTool = trim((string) ($this->seo?->description ?? ''));
        if ($fromTool !== '') {
            return $fromTool;
        }

        $excerpt = trim(strip_tags((string) $this->getTranslation('excerpt', $locale, false)));
        if ($excerpt !== '') {
            return mb_substr($excerpt, 0, 300);
        }

        return mb_substr(trim(strip_tags($this->bodyHtml($locale))), 0, 300);
    }

    public function bodyHtml(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $html = trim((string) $this->getTranslation('body', $locale, false));
        if ($html === '') {
            $html = trim((string) $this->getTranslation('body', $locale === 'ar' ? 'en' : 'ar', false));
        }

        if ($html === '') {
            return '';
        }

        try {
            return RichContentRenderer::make($html)
                ->fileAttachmentsDisk('public')
                ->fileAttachmentsVisibility('public')
                ->toHtml();
        } catch (\Throwable) {
            return Str::sanitizeHtml($html);
        }
    }

    public function getCoverImageUrlAttribute(): ?string
    {
        if (! $this->image_path || ! Storage::disk('public')->exists($this->image_path)) {
            return null;
        }

        return url(Storage::disk('public')->url(str_replace('\\', '/', $this->image_path)));
    }

    public function openGraphImageUrl(): ?string
    {
        $image = $this->seo?->og_image;
        if (is_array($image)) {
            $image = $image[0] ?? null;
        }

        if (is_string($image) && $image !== '') {
            if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) {
                return $image;
            }

            if (Storage::disk('public')->exists($image)) {
                return url(Storage::disk('public')->url(str_replace('\\', '/', $image)));
            }
        }

        return $this->cover_image_url;
    }

    private function fillMissingSlugs(): void
    {
        $english = trim((string) $this->getTranslation('slug', 'en', false));
        if ($english === '') {
            $english = Str::slug((string) $this->getTranslation('title', 'en', false));
        }
        if ($english === '') {
            $english = 'post';
        }

        $this->setTranslation('slug', 'en', $this->uniqueSlug($english, 'en'));

        $arabic = trim((string) $this->getTranslation('slug', 'ar', false));
        if ($arabic === '') {
            $arabic = (string) $this->getTranslation('slug', 'en', false);
        }

        $this->setTranslation('slug', 'ar', $this->uniqueSlug($arabic, 'ar'));
    }

    private function uniqueSlug(string $slug, string $locale): string
    {
        $candidate = $slug;
        $suffix = 2;

        while (static::query()
            ->when($this->exists, fn (Builder $query) => $query->whereKeyNot($this->getKey()))
            ->where('slug->'.$locale, $candidate)
            ->exists()) {
            $candidate = $slug.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }
}
