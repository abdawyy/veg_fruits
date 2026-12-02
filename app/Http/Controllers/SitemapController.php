<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Category;
use App\Models\ProduceBox;
use App\Models\Product;
use Illuminate\Http\Response;

final class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = [
            route('store.home'),
            route('store.shop'),
            route('store.fruits'),
            route('store.vegetables'),
            route('store.boxes'),
            route('store.services'),
            route('store.blog'),
        ];

        Category::query()->where('is_active', true)->orderBy('id')->each(function (Category $category) use (&$urls): void {
            $slug = (string) $category->getTranslation('slug', 'en');
            $urls[] = match ($slug) {
                'fruits' => route('store.fruits'),
                'vegetables' => route('store.vegetables'),
                default => route('store.shop').'#cat-'.$category->id,
            };
        });

        Product::query()->where('is_active', true)->orderBy('id')->each(function (Product $product) use (&$urls): void {
            $urls[] = route('store.product', $product);
        });

        ProduceBox::query()->where('is_active', true)->orderBy('id')->each(function (ProduceBox $box) use (&$urls): void {
            $urls[] = route('store.boxes.show', $box);
        });

        BlogPost::query()->published()->orderBy('id')->each(function (BlogPost $post) use (&$urls): void {
            $urls[] = route('store.blog.show', $post);
        });

        $body = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">';

        foreach (array_unique($urls) as $url) {
            $arabic = $this->withLocale($url, 'ar');
            $english = $this->withLocale($url, 'en');
            $body .= '<url><loc>'.e($arabic).'</loc>'
                .'<xhtml:link rel="alternate" hreflang="ar-EG" href="'.e($arabic).'"/>'
                .'<xhtml:link rel="alternate" hreflang="en-EG" href="'.e($english).'"/>'
                .'<xhtml:link rel="alternate" hreflang="x-default" href="'.e($arabic).'"/>'
                .'</url>';
        }

        $body .= '</urlset>';

        return response($body, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function withLocale(string $url, string $locale): string
    {
        $separator = str_contains($url, '?') ? '&' : '?';

        return $url.$separator.'locale='.$locale;
    }
}
