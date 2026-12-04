@php
    $seo = $page['props']['seo'] ?? app(\App\Services\SeoService::class)->build(request());
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title inertia>{{ $seo['title'] ?? config('app.name', 'SILIH') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <meta name="theme-color" content="#9fe870">
        <meta data-silih-ssr-seo name="description" content="{{ $seo['description'] ?? '' }}">
        <meta data-silih-ssr-seo name="robots" content="{{ $seo['robots'] ?? 'noindex, nofollow' }}">
        <link data-silih-ssr-seo rel="canonical" href="{{ $seo['canonical'] ?? url()->current() }}">

        {{-- Open Graph --}}
        <meta data-silih-ssr-seo property="og:type" content="{{ $seo['og_type'] ?? 'website' }}">
        <meta data-silih-ssr-seo property="og:site_name" content="{{ $seo['site_name'] ?? config('app.name', 'SILIH') }}">
        <meta data-silih-ssr-seo property="og:locale" content="{{ $seo['locale'] ?? 'id_ID' }}">
        <meta data-silih-ssr-seo property="og:locale:alternate" content="{{ $seo['alternate_locale'] ?? 'en_US' }}">
        <meta data-silih-ssr-seo property="og:title" content="{{ $seo['title'] ?? config('app.name', 'SILIH') }}">
        <meta data-silih-ssr-seo property="og:description" content="{{ $seo['description'] ?? '' }}">
        <meta data-silih-ssr-seo property="og:url" content="{{ $seo['canonical'] ?? url()->current() }}">
        <meta data-silih-ssr-seo property="og:image" content="{{ $seo['image'] ?? asset('favicon.svg') }}">

        {{-- Twitter Card --}}
        <meta data-silih-ssr-seo name="twitter:card" content="summary_large_image">
        <meta data-silih-ssr-seo name="twitter:title" content="{{ $seo['title'] ?? config('app.name', 'SILIH') }}">
        <meta data-silih-ssr-seo name="twitter:description" content="{{ $seo['description'] ?? '' }}">
        <meta data-silih-ssr-seo name="twitter:image" content="{{ $seo['image'] ?? asset('favicon.svg') }}">

        @foreach (($seo['schemas'] ?? []) as $schema)
            <script data-silih-ssr-seo type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        @endforeach

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,900&display=swap" rel="stylesheet" />
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx'])
        @inertiaHead
    </head>
    <body class="bg-canvas text-ink font-sans antialiased selection:bg-primary selection:text-on-primary">
        <div id="app" data-page="{{ json_encode($page) }}"></div>
    </body>
</html>
