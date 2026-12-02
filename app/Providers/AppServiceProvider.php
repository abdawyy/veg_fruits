<?php

namespace App\Providers;

use App\Contracts\Sms\SmsSenderInterface;
use App\Events\OrderCreated;
use App\Http\Controllers\LivewireUploadController;
use App\Listeners\OnOrderCreatedGenerateInvoiceAndNotify;
use App\Models\BlogPost;
use App\Models\Order;
use App\Models\ProduceBox;
use App\Models\Product;
use App\Models\SeoSetting;
use App\Observers\OrderObserver;
use App\Sms\HttpSmsSender;
use App\Sms\LogSmsSender;
use App\Support\Cms;
use App\Support\Pdf\PdfRenderer;
use App\Support\StoreCart;
use App\Support\StoreSeo;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Facades\GenerateSignedUploadUrlFacade;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\GenerateSignedUploadUrl;
use Livewire\Mechanisms\HandleRequests\EndpointResolver;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PdfRenderer::class);

        $this->app->bind(SmsSenderInterface::class, function (): SmsSenderInterface {
            return match (config('aldawy.sms.driver')) {
                'http' => $this->app->make(HttpSmsSender::class),
                default => $this->app->make(LogSmsSender::class),
            };
        });
    }

    public function boot(): void
    {
        $this->configureLocalAssetUrls();
        $this->ensureUploadDirectoriesExist();
        $this->useSameOriginLivewireUploads();

        Order::observe(OrderObserver::class);

        Event::listen(OrderCreated::class, OnOrderCreatedGenerateInvoiceAndNotify::class);

        RateLimiter::for('cart', fn (Request $request) => Limit::perMinute(40)->by($request->ip()));
        RateLimiter::for('blog-comments', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(8)->by(
            $request->ip().'|'.($request->hasSession() ? ($request->session()->getId() ?: 'guest') : 'api')
        ));

        $storefrontComposer = function (\Illuminate\View\View $view): void {
            $view->with('cartLineCount', StoreCart::lineCount());
            $view->with('activeProductCount', Product::query()->active()->count());

            $route = request()->route()?->getName();
            $meta = StoreSeo::pageMeta($route);
            $pageTitle = $meta['title'] !== '' && $meta['title'] !== null
                ? (string) $meta['title']
                : match ($route) {
                    'store.home' => __('aldawy.hero_title'),
                    'store.shop' => __('aldawy.shop_title'),
                    'store.fruits' => __('aldawy.fruits_title'),
                    'store.vegetables' => __('aldawy.vegetables_title'),
                    'store.services' => __('aldawy.services_title'),
                    'store.blog' => __('aldawy.blog_title'),
                    'store.blog.show' => ($post = request()->route('blogPost')) instanceof BlogPost
                        ? $post->seoTitle()
                        : __('aldawy.blog_title'),
                    'store.boxes' => __('aldawy.boxes_title'),
                    'store.boxes.show' => ($box = request()->route('produceBox')) instanceof ProduceBox
                        ? $box->seoTitle()
                        : __('aldawy.boxes_title'),
                    'store.cart' => __('aldawy.cart_title'),
                    'store.checkout.thanks' => __('aldawy.checkout_thanks_title'),
                    'store.product' => request()->route('product')?->getTranslation('name', app()->getLocale()) ?? config('app.name'),
                    default => config('app.name'),
                };
            $pageDesc = $meta['description'] !== '' && $meta['description'] !== null
                ? (string) $meta['description']
                : match ($route) {
                    'store.home' => __('aldawy.hero_sub'),
                    'store.shop' => __('aldawy.shop_subtitle'),
                    'store.fruits' => __('aldawy.fruits_subtitle'),
                    'store.vegetables' => __('aldawy.vegetables_subtitle'),
                    'store.services' => __('aldawy.services_intro'),
                    'store.blog' => __('aldawy.blog_sub'),
                    'store.blog.show' => ($post = request()->route('blogPost')) instanceof BlogPost
                        ? $post->seoDescription()
                        : __('aldawy.blog_sub'),
                    'store.boxes' => __('aldawy.boxes_sub'),
                    'store.boxes.show' => ($box = request()->route('produceBox')) instanceof ProduceBox
                        ? $box->seoDescription()
                        : __('aldawy.box_subscribe_sub'),
                    'store.cart' => __('aldawy.cart_sub'),
                    'store.checkout.thanks' => __('aldawy.checkout_thanks_meta'),
                    default => '',
                };
            $og = SeoSetting::current()->og_image_url;
            if ($route === 'store.boxes.show' && ($box = request()->route('produceBox')) instanceof ProduceBox && $box->cover_image_url) {
                $og = $box->cover_image_url;
            }
            if ($route === 'store.product' && ($product = request()->route('product')) instanceof Product && $product->display_image_url) {
                $og = $product->display_image_url;
            }
            if ($route === 'store.blog.show' && ($post = request()->route('blogPost')) instanceof BlogPost) {
                $og = $post->openGraphImageUrl() ?: $og;
                if (filled($post->seo?->canonical_url)) {
                    $view->with('pageCanonical', $post->seo->canonical_url);
                }
                if (filled($post->seo?->robots)) {
                    $view->with('pageRobots', $post->seo->robots);
                }
            }

            $pageTitle = trim((string) $pageTitle);
            $htmlTitle = str_ends_with($pageTitle, 'AL-DAWY') ? $pageTitle : $pageTitle.' — AL-DAWY';
            $view->with('htmlTitle', $htmlTitle);
            $view->with('pageMetaDescription', $pageDesc);
            $view->with('ogImageUrl', $og);
            $view->with('cms', fn (string $key, string $fallback = ''): string => Cms::text($key, $fallback));
        };

        View::composer([
            'layouts.store',
            'store.home',
            'store.shop',
            'store.category-shop',
            'store.cart',
            'store.checkout-thanks',
            'store.product',
            'store.services',
            'store.boxes.index',
            'store.boxes.show',
            'store.blog.index',
            'store.blog.show',
        ], $storefrontComposer);
    }

    /**
     * Sign the upload URL without the host, and handle that route ourselves.
     * An absolute URL signed for APP_URL (or http while the browser is on https)
     * comes back as 401, which Filament shows as "failed to upload".
     */
    private function useSameOriginLivewireUploads(): void
    {
        $this->app->booted(function (): void {
            $target = trim(EndpointResolver::uploadPath(), '/');

            foreach (app('router')->getRoutes() as $route) {
                if ($route->uri() !== $target || ! in_array('POST', $route->methods(), true)) {
                    continue;
                }

                $route->uses(LivewireUploadController::class.'@handle');
            }

            GenerateSignedUploadUrlFacade::swap(new class extends GenerateSignedUploadUrl
            {
                public function forLocal()
                {
                    return URL::temporarySignedRoute(
                        'livewire.upload-file',
                        now()->addMinutes(FileUploadConfiguration::maxUploadTime()),
                        absolute: false,
                    );
                }

                public function forS3($file, $visibility = 'private')
                {
                    if (app()->runningUnitTests()) {
                        return [];
                    }

                    return parent::forS3($file, $visibility);
                }
            });
        });
    }

    /**
     * Signed Livewire upload URLs must match the browser origin (scheme + host + port).
     * Without this, APP_URL=http://localhost sends uploads to port 80 while `artisan serve`
     * runs on :8000 — the UI stays stuck on "Uploading".
     */
    private function configureLocalAssetUrls(): void
    {
        if ($this->app->runningInConsole() || ! $this->app->bound('request')) {
            return;
        }

        $rootUrl = request()->getSchemeAndHttpHost();

        if ($rootUrl === '') {
            return;
        }

        // Signed Livewire upload URLs must use the host the browser is on.
        // A mismatch (APP_URL localhost vs 127.0.0.1, or the wrong port)
        // makes the upload request fail with "failed to upload".
        URL::forceRootUrl($rootUrl);
        URL::forceScheme(request()->getScheme());
    }

    private function ensureUploadDirectoriesExist(): void
    {
        foreach ([
            storage_path('app/public/livewire-tmp'),
            storage_path('app/public/products'),
            storage_path('app/public/home-banners'),
            storage_path('app/private/livewire-tmp'),
            storage_path('app/private/imports'),
        ] as $directory) {
            // Hosting panels sometimes create a FILE named livewire-tmp instead of a folder.
            // That breaks Filament image save with:
            // UnableToRetrieveMetadata … livewire-tmp/livewire-tmp
            if (File::exists($directory) && ! File::isDirectory($directory)) {
                File::delete($directory);
            }

            if (! File::isDirectory($directory)) {
                File::makeDirectory($directory, 0755, true);
            }
        }

        foreach ([
            storage_path('app/public/livewire-tmp/livewire-tmp'),
            storage_path('app/private/livewire-tmp/livewire-tmp'),
        ] as $nested) {
            // A file at this path breaks Livewire metadata lookups. A directory
            // here can be an in-progress upload, so leave directories alone.
            if (File::isFile($nested)) {
                File::delete($nested);
            }
        }
    }
}
