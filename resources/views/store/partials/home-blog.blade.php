@if (($blogPosts ?? collect())->isNotEmpty())
    <section class="border-t border-slate-200 bg-surface/60 py-16 dark:border-slate-800 dark:bg-slate-900/40">
        <div class="mx-auto max-w-6xl px-4">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="aldawy-section-title">{{ __('aldawy.blog_home_title') }}</h2>
                    <p class="mt-2 text-slate-500 dark:text-slate-400">{{ __('aldawy.blog_home_sub') }}</p>
                </div>
                <a href="{{ route('store.blog') }}" class="text-sm font-bold text-brand hover:underline">{{ __('aldawy.blog_home_all') }}</a>
            </div>
            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($blogPosts as $post)
                    <a href="{{ route('store.blog.show', $post) }}" class="aldawy-card block overflow-hidden !p-0">
                        <div class="aspect-[16/10] bg-brand/10">
                            @if ($post->cover_image_url)
                                <img src="{{ $post->cover_image_url }}" alt="" class="h-full w-full object-cover" loading="lazy">
                            @else
                                <span class="flex h-full items-center justify-center text-4xl" aria-hidden="true">📝</span>
                            @endif
                        </div>
                        <div class="p-5">
                            <h3 class="text-lg font-bold text-slate-800 dark:text-white">{{ $post->getTranslation('title', app()->getLocale()) }}</h3>
                            @if ($excerpt = $post->getTranslation('excerpt', app()->getLocale()))
                                <p class="mt-2 line-clamp-2 text-sm text-slate-600 dark:text-slate-300">{{ $excerpt }}</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif
