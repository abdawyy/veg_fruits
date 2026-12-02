<!DOCTYPE html>
<html lang="{{ app()->getLocale() === 'ar' ? 'ar-EG' : 'en-EG' }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#16a34a">
    <title>{{ $htmlTitle ?? config('app.name').' — AL-DAWY' }}</title>
    <meta property="og:title" content="{{ $htmlTitle ?? config('app.name').' — AL-DAWY' }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ request()->fullUrlWithQuery(['locale' => app()->getLocale()]) }}">
    <meta name="geo.region" content="EG">
    <meta name="geo.placename" content="Egypt">
    <meta property="og:locale" content="{{ app()->getLocale() === 'ar' ? 'ar_EG' : 'en_EG' }}">
    <meta property="og:locale:alternate" content="{{ app()->getLocale() === 'ar' ? 'en_EG' : 'ar_EG' }}">
    @if (! empty($pageRobots))
        <meta name="robots" content="{{ $pageRobots }}">
    @endif
    <link rel="canonical" href="{{ $pageCanonical ?? request()->fullUrlWithQuery(['locale' => app()->getLocale()]) }}">
    <link rel="alternate" hreflang="ar-EG" href="{{ request()->fullUrlWithQuery(['locale' => 'ar']) }}">
    <link rel="alternate" hreflang="en-EG" href="{{ request()->fullUrlWithQuery(['locale' => 'en']) }}">
    <link rel="alternate" hreflang="x-default" href="{{ request()->fullUrlWithQuery(['locale' => 'ar']) }}">
    @if (! empty($pageMetaDescription))
        <meta name="description" content="{{ $pageMetaDescription }}">
        <meta property="og:description" content="{{ $pageMetaDescription }}">
    @endif
    @if (! empty($ogImageUrl))
        <meta property="og:image" content="{{ $ogImageUrl }}">
    @endif
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700|noto-sans-arabic:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @include('partials.aldawy-theme')
    <style>.font-brand { font-family: "Instrument Sans", "Noto Sans Arabic", ui-sans-serif, system-ui, sans-serif; }</style>
    @include('partials.storefront-analytics')
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'GroceryStore',
            'name' => 'AL-DAWY',
            'url' => route('store.home'),
            'areaServed' => ['@type' => 'Country', 'name' => 'Egypt'],
            'availableLanguage' => ['Arabic', 'English'],
            'currenciesAccepted' => 'EGP',
            'paymentAccepted' => 'Cash',
            'address' => ['@type' => 'PostalAddress', 'addressCountry' => 'EG'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
</head>
<body
    class="aldawy-site-bg flex min-h-screen flex-col bg-transparent font-brand text-slate-800 antialiased selection:bg-brand/25 selection:text-brand-dark dark:text-slate-100"
    x-data="{ navOpen: false }"
    data-cart-url="{{ route('store.cart') }}"
    data-toast-view-cart="{{ __('aldawy.toast_view_cart') }}"
    data-toast-dismiss="{{ __('aldawy.toast_dismiss') }}"
>
    <div class="aldawy-top-accent" aria-hidden="true"></div>
    <livewire:store.price-notice-banner />

    @include('store.partials.navbar')

    <main class="min-w-0 w-full flex-1">
        <div id="aldawy-toast-root" class="aldawy-toast-root" aria-live="polite" aria-atomic="true"></div>

        @include('store.partials.flash-status')

        @yield('content')
    </main>

    @include('store.partials.footer')
    <livewire:store.cart-preview-drawer />
    @livewireScripts
</body>
</html>
