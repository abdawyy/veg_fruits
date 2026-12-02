@extends('layouts.store')

@php
    $locale = app()->getLocale();
    $bodyHtml = $post->bodyHtml($locale);
@endphp

@section('content')
    @include('store.partials.trust-bar')

    <div class="aldawy-hero-bg border-b border-slate-200 py-10 dark:border-slate-800">
        <div class="mx-auto max-w-3xl px-4">
            <nav class="aldawy-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('store.blog') }}">{{ __('aldawy.blog_title') }}</a>
                <span aria-hidden="true">/</span>
                <span class="text-slate-800 dark:text-slate-200">{{ $post->getTranslation('title', $locale) }}</span>
            </nav>
            @if ($post->show_date && $post->published_at)
                <time class="mt-6 block text-xs font-semibold uppercase tracking-wide text-brand" datetime="{{ $post->published_at->toDateString() }}">
                    {{ $post->published_at->locale($locale)->isoFormat('D MMMM YYYY') }}
                </time>
            @endif
            @if ($post->show_author && filled($post->author_name))
                <p class="mt-3 text-sm font-semibold text-slate-500">{{ __('aldawy.blog_author', ['name' => $post->author_name]) }}</p>
            @endif
            <h1 class="mt-3 text-3xl font-extrabold text-slate-900 dark:text-white sm:text-4xl">
                {{ $post->getTranslation('title', $locale) }}
            </h1>
            @if ($excerpt = $post->getTranslation('excerpt', $locale))
                <p class="mt-4 text-lg text-slate-600 dark:text-slate-300">{{ $excerpt }}</p>
            @endif
        </div>
    </div>

    <article class="mx-auto max-w-3xl px-4 py-12">
        @if ($post->cover_image_url)
            <img src="{{ $post->cover_image_url }}" alt="" class="mb-10 aspect-[16/9] w-full rounded-2xl object-cover">
        @endif

        @if ($bodyHtml !== '')
            <div class="text-base leading-relaxed text-slate-700 dark:text-slate-300 [&_a]:font-semibold [&_a]:text-brand [&_a]:underline [&_h2]:mt-8 [&_h2]:text-2xl [&_h2]:font-bold [&_h2]:text-slate-900 dark:[&_h2]:text-white [&_h3]:mt-5 [&_h3]:text-lg [&_h3]:font-semibold [&_h3]:text-slate-900 dark:[&_h3]:text-white [&_img]:my-6 [&_img]:w-full [&_img]:rounded-2xl [&_p]:mt-3 [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:ps-5 [&_ol]:mt-3 [&_ol]:list-decimal [&_ol]:ps-5 [&_li]:mt-1">
                {!! $bodyHtml !!}
            </div>
        @endif

        <section class="mt-14 border-t border-slate-200 pt-10 dark:border-slate-800">
            <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white">{{ __('aldawy.blog_comments') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('aldawy.blog_comment_guest') }}</p>

            <div class="mt-6 space-y-4">
                @forelse ($post->visibleComments as $comment)
                    <article class="rounded-2xl border border-slate-200 bg-surface p-4 dark:border-slate-800 dark:bg-slate-900">
                        <p class="text-sm font-bold text-slate-800 dark:text-white">{{ $comment->author_name }}</p>
                        <p class="mt-2 whitespace-pre-line text-sm text-slate-600 dark:text-slate-300">{{ $comment->body }}</p>
                    </article>
                @empty
                    <p class="text-sm text-slate-500">{{ __('aldawy.blog_no_comments') }}</p>
                @endforelse
            </div>

            <form method="post" action="{{ route('store.blog.comments.store', $post) }}" class="mt-8 space-y-4">
                @csrf
                <div class="hidden" aria-hidden="true">
                    <label for="website">Website</label>
                    <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                </div>
                <div>
                    <label for="comment-name" class="mb-1 block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('aldawy.blog_comment_name') }}</label>
                    <input id="comment-name" name="author_name" value="{{ old('author_name') }}" required maxlength="80" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm dark:border-slate-700 dark:bg-slate-900">
                    @error('author_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="comment-body" class="mb-1 block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('aldawy.blog_comment_body') }}</label>
                    <textarea id="comment-body" name="body" required maxlength="2000" rows="4" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm dark:border-slate-700 dark:bg-slate-900">{{ old('body') }}</textarea>
                    @error('body')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="aldawy-btn-primary !px-6 !py-2.5 !text-sm">{{ __('aldawy.blog_comment_submit') }}</button>
            </form>
        </section>

        <a href="{{ route('store.blog') }}" class="mt-12 inline-flex text-sm font-bold text-brand hover:underline">
            {{ __('aldawy.blog_back') }}
        </a>
    </article>
@endsection
