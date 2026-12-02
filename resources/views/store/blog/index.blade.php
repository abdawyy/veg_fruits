@extends('layouts.store')

@section('content')
    @include('store.partials.trust-bar')

    <div class="aldawy-hero-bg border-b border-slate-200 py-12 dark:border-slate-800">
        <div class="mx-auto max-w-6xl px-4">
            <p class="aldawy-kicker mb-4">{{ __('aldawy.nav_blog') }}</p>
            <h1 class="text-3xl font-extrabold text-slate-800 dark:text-white sm:text-4xl">{{ __('aldawy.blog_title') }}</h1>
            <p class="mt-3 max-w-2xl text-slate-600 dark:text-slate-400">{{ __('aldawy.blog_sub') }}</p>
        </div>
    </div>

    <div class="mx-auto max-w-6xl px-4 py-12">
        @if ($posts->isEmpty())
            <p class="rounded-2xl border border-dashed border-slate-200 bg-surface p-12 text-center text-slate-500 dark:border-slate-700 dark:bg-slate-900">
                {{ __('aldawy.blog_empty') }}
            </p>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts as $post)
                    <article class="aldawy-card flex flex-col overflow-hidden !p-0">
                        <a href="{{ route('store.blog.show', $post) }}" class="relative block aspect-[16/10] overflow-hidden bg-brand/10">
                            @if ($post->cover_image_url)
                                <img src="{{ $post->cover_image_url }}" alt="" class="h-full w-full object-cover transition duration-500 hover:scale-105" loading="lazy">
                            @else
                                <span class="flex h-full items-center justify-center text-5xl" aria-hidden="true">📝</span>
                            @endif
                        </a>
                        <div class="flex flex-1 flex-col p-5">
                            @if ($post->show_date && $post->published_at)
                                <time class="text-xs font-semibold uppercase tracking-wide text-brand" datetime="{{ $post->published_at->toDateString() }}">
                                    {{ $post->published_at->locale(app()->getLocale())->isoFormat('D MMMM YYYY') }}
                                </time>
                            @endif
                            @if ($post->show_author && filled($post->author_name))
                                <p class="mt-2 text-sm font-semibold text-slate-500">{{ __('aldawy.blog_author', ['name' => $post->author_name]) }}</p>
                            @endif
                            <h2 class="mt-2 text-xl font-bold text-slate-800 dark:text-white">
                                <a href="{{ route('store.blog.show', $post) }}" class="hover:text-brand">
                                    {{ $post->getTranslation('title', app()->getLocale()) }}
                                </a>
                            </h2>
                            @if ($excerpt = $post->getTranslation('excerpt', app()->getLocale()))
                                <p class="mt-2 line-clamp-3 text-sm text-slate-600 dark:text-slate-300">{{ $excerpt }}</p>
                            @endif
                            <a href="{{ route('store.blog.show', $post) }}" class="aldawy-btn-primary mt-6 w-full !py-2.5 !text-sm">
                                {{ __('aldawy.blog_read') }}
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-10">
                {{ $posts->links() }}
            </div>
        @endif
    </div>
@endsection
