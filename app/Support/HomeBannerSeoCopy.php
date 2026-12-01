<?php

namespace App\Support;

use App\Models\HomeBanner;

final class HomeBannerSeoCopy
{
    /**
     * @return array<string, array{meta_title: array{en: string, ar: string}, meta_description: array{en: string, ar: string}}>
     */
    public static function all(): array
    {
        /** @var array<string, array{meta_title: array{en: string, ar: string}, meta_description: array{en: string, ar: string}}> */
        return require database_path('seeders/Catalog/home_banner_seo.php');
    }

    /**
     * @return array{meta_title: array{en: string, ar: string}, meta_description: array{en: string, ar: string}}|null
     */
    public static function forTitle(string $englishTitle): ?array
    {
        return self::all()[$englishTitle] ?? null;
    }

    /** Write catalog SEO copy onto matching banners. Images, links, and schedule stay as they are. */
    public static function applyToBanners(): int
    {
        $updated = 0;

        foreach (self::all() as $title => $copy) {
            $matched = HomeBanner::query()
                ->get()
                ->filter(fn (HomeBanner $banner): bool => (string) data_get($banner->title, 'en') === $title);

            foreach ($matched as $banner) {
                $banner->meta_title = $copy['meta_title'];
                $banner->meta_description = $copy['meta_description'];
                $banner->save();
                $updated++;
            }
        }

        return $updated;
    }
}
